<?php
declare(strict_types=1);
session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['display_name'] ?? 'Travel team';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$flash = null;
if (isset($_SESSION['pkg_flash']) && is_array($_SESSION['pkg_flash'])) {
    $flash = $_SESSION['pkg_flash'];
    unset($_SESSION['pkg_flash']);
}

function formatPhp(float|string $amount): string
{
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
}

function resolveImagePath(?string $path): string
{
    $trimmed = trim((string) $path);
    return $trimmed !== '' ? $trimmed : '../assets/images/travel-logo-blue.png';
}

function getIndexedUploadedFile(array $filesGroup, int|string $idx): ?array
{
    if (!isset($filesGroup['error'][$idx])) {
        return null;
    }

    return [
        'name'     => $filesGroup['name'][$idx] ?? '',
        'type'     => $filesGroup['type'][$idx] ?? '',
        'tmp_name' => $filesGroup['tmp_name'][$idx] ?? '',
        'error'    => $filesGroup['error'][$idx],
        'size'     => $filesGroup['size'][$idx] ?? 0,
    ];
}

function handleImageUpload(?array $file, string $existingPath, string $prefix = 'pkg', int $maxBytes = 5242880): array
{
    if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [
            'ok'       => true,
            'path'     => trim($existingPath),
            'uploaded' => false,
            'error'    => '',
        ];
    }

    $uploadError = (int) $file['error'];
    if ($uploadError !== UPLOAD_ERR_OK) {
        $message = match ($uploadError) {
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE => 'Image exceeds the server upload size limit.',
            UPLOAD_ERR_PARTIAL   => 'Image upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary upload folder.',
            UPLOAD_ERR_CANT_WRITE => 'Server failed to write the uploaded image to disk.',
            default              => 'Image upload failed. Please try again.',
        };

        return ['ok' => false, 'path' => '', 'uploaded' => false, 'error' => $message];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        $limitMb = (int) round($maxBytes / 1048576);
        return [
            'ok'       => false,
            'path'     => '',
            'uploaded' => false,
            'error'    => "Image must be between 1 byte and {$limitMb} MB.",
        ];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'path' => '', 'uploaded' => false, 'error' => 'Invalid file upload.'];
    }

    $allowedMimes = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmpPath);

    if (!isset($allowedMimes[$mime])) {
        return [
            'ok'       => false,
            'path'     => '',
            'uploaded' => false,
            'error'    => 'Only PNG, JPEG, and WebP images are allowed.',
        ];
    }

    $uploadDir = __DIR__ . '/../assets/images/uploads';
    $webPrefix = '../assets/images/uploads/';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        error_log('Failed to create upload directory: ' . $uploadDir);
        return ['ok' => false, 'path' => '', 'uploaded' => false, 'error' => 'Could not create the image upload folder.'];
    }

    if (!is_writable($uploadDir)) {
        error_log('Upload directory is not writable: ' . $uploadDir);
        return ['ok' => false, 'path' => '', 'uploaded' => false, 'error' => 'Image upload folder is not writable.'];
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'img';
    $filename   = sprintf('%s_%s.%s', $safePrefix, bin2hex(random_bytes(12)), $allowedMimes[$mime]);
    $destPath   = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        error_log('move_uploaded_file failed for: ' . $destPath);
        return ['ok' => false, 'path' => '', 'uploaded' => false, 'error' => 'Failed to save the uploaded image.'];
    }

    return [
        'ok'       => true,
        'path'     => $webPrefix . $filename,
        'uploaded' => true,
        'error'    => '',
    ];
}

function cleanupUploadedFiles(array $webPaths): void
{
    $uploadDir = __DIR__ . '/../assets/images/uploads';

    foreach ($webPaths as $webPath) {
        $filename = basename((string) $webPath);
        if ($filename === '' || $filename === '.' || $filename === '..') {
            continue;
        }

        $fullPath = $uploadDir . '/' . $filename;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

$rawMode    = strtolower(trim((string) ($_GET['mode'] ?? 'view')));
$mode       = in_array($rawMode, ['view', 'edit', 'add'], true) ? $rawMode : 'view';
$isEditable = ($mode === 'edit' || $mode === 'add');

$package_id = 0;
$notFound   = false;

if ($mode !== 'add') {
    $rawId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($rawId !== false && $rawId !== null && $rawId > 0) {
        $package_id = $rawId;
    } else {
        $notFound = true;
    }
}

$destinations = [];
$inquiryCount = 0;
$loadError    = '';

$pkgData = [
    'package_id'            => 0,
    'destination_id'        => 0,
    'nation_name'           => '',
    'nation_title'          => '',
    'package_title'         => '',
    'description'           => '',
    'price'                 => '',
    'num_days'              => '',
    'num_nights'            => '',
    'vibe_description'      => '',
    'essential_description' => '',
    'image_path'            => '../assets/images/travel-logo-blue.png',
    'is_featured'           => 0,
    'status'                => 'active',
    'schedules'             => [],
    'itineraries'           => [],
    'inclusions'            => [],
    'exclusions'            => [],
    'checklist'             => [],
];

try {
    $destinations = $pdo->query("
        SELECT destination_id, nation_name, nation_title
        FROM Destinations
        ORDER BY nation_name ASC
    ")->fetchAll();

    if ($mode !== 'add' && !$notFound) {
        $stmt = $pdo->prepare("
            SELECT
                p.package_id,
                p.destination_id,
                p.package_title,
                p.description,
                p.price,
                p.num_days,
                p.num_nights,
                p.vibe_description,
                p.essential_description,
                p.image_path,
                p.is_featured,
                p.status,
                d.nation_name,
                d.nation_title
            FROM Packages p
            JOIN Destinations d ON d.destination_id = p.destination_id
            WHERE p.package_id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $package_id]);
        $pkgRow = $stmt->fetch();

        if (!$pkgRow) {
            $notFound = true;
        } else {
            $pkgData['package_id']            = (int) $pkgRow['package_id'];
            $pkgData['destination_id']        = (int) $pkgRow['destination_id'];
            $pkgData['nation_name']           = (string) $pkgRow['nation_name'];
            $pkgData['nation_title']          = (string) $pkgRow['nation_title'];
            $pkgData['package_title']         = (string) $pkgRow['package_title'];
            $pkgData['description']           = (string) $pkgRow['description'];
            $pkgData['price']                 = (string) $pkgRow['price'];
            $pkgData['num_days']              = (int) $pkgRow['num_days'];
            $pkgData['num_nights']            = (int) $pkgRow['num_nights'];
            $pkgData['vibe_description']      = (string) $pkgRow['vibe_description'];
            $pkgData['essential_description'] = (string) $pkgRow['essential_description'];
            $pkgData['image_path']            = resolveImagePath($pkgRow['image_path']);
            $pkgData['is_featured']           = (int) $pkgRow['is_featured'];
            $pkgData['status']                = (string) $pkgRow['status'];

            $stmt = $pdo->prepare("
                SELECT
                    ps.schedule_id,
                    ps.start_date,
                    ps.max_slots,
                    ps.booked_slots,
                    ps.status,
                    (SELECT COUNT(*)
                     FROM Package_Inquiries pi
                     WHERE pi.schedule_id = ps.schedule_id) AS inquiry_count
                FROM Package_Schedules ps
                WHERE ps.package_id = :id
                ORDER BY ps.start_date ASC, ps.schedule_id ASC
            ");
            $stmt->execute([':id' => $package_id]);
            foreach ($stmt->fetchAll() as $row) {
                $maxSlots    = (int) $row['max_slots'];
                $bookedSlots = (int) $row['booked_slots'];
                $pkgData['schedules'][] = [
                    'schedule_id'     => (int) $row['schedule_id'],
                    'start_date'      => (string) $row['start_date'],
                    'max_slots'       => $maxSlots,
                    'booked_slots'    => $bookedSlots,
                    'remaining_slots' => max(0, $maxSlots - $bookedSlots),
                    'status'          => (string) $row['status'],
                    'inquiry_count'   => (int) $row['inquiry_count'],
                ];
            }

            $stmt = $pdo->prepare("
                SELECT itinerary_id, location_title, activity_details, image_path
                FROM Itineraries
                WHERE package_id = :id
                ORDER BY itinerary_id ASC
            ");
            $stmt->execute([':id' => $package_id]);
            foreach ($stmt->fetchAll() as $row) {
                $pkgData['itineraries'][] = [
                    'itinerary_id'     => (int) $row['itinerary_id'],
                    'location_title'   => (string) $row['location_title'],
                    'activity_details' => (string) $row['activity_details'],
                    'image_path'       => resolveImagePath($row['image_path']),
                ];
            }

            $stmt = $pdo->prepare("
                SELECT inclusion_id, item_type, description
                FROM Package_Inclusions
                WHERE package_id = :id
                ORDER BY inclusion_id ASC
            ");
            $stmt->execute([':id' => $package_id]);
            foreach ($stmt->fetchAll() as $row) {
                $entry = [
                    'inclusion_id' => (int) $row['inclusion_id'],
                    'description'  => (string) $row['description'],
                ];
                if ($row['item_type'] === 'exclusion') {
                    $pkgData['exclusions'][] = $entry;
                } else {
                    $pkgData['inclusions'][] = $entry;
                }
            }

            $stmt = $pdo->prepare("
                SELECT checklist_id, item_name
                FROM Package_Checklist
                WHERE package_id = :id
                ORDER BY checklist_id ASC
            ");
            $stmt->execute([':id' => $package_id]);
            foreach ($stmt->fetchAll() as $row) {
                $pkgData['checklist'][] = [
                    'checklist_id' => (int) $row['checklist_id'],
                    'item_name'    => (string) $row['item_name'],
                ];
            }

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM Package_Inquiries
                WHERE package_id = :id
            ");
            $stmt->execute([':id' => $package_id]);
            $inquiryCount = (int) $stmt->fetchColumn();
        }
    }
} catch (PDOException $e) {
    error_log('Package view query failed: ' . $e->getMessage());
    $loadError = 'Could not load package details right now. Please try again.';
}

$formErrors = [];
$newUploads = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postedToken   = (string) ($_POST['csrf_token'] ?? '');
    $postAction    = trim((string) ($_POST['action'] ?? ''));

    if (empty($_POST) && empty($_FILES) && $contentLength > 0) {
        $formErrors[] = 'Uploaded files exceed the server post size limit. Try smaller images.';
    } elseif (!hash_equals($csrfToken, $postedToken)) {
        http_response_code(403);
        $formErrors[] = 'Invalid or expired form token. Please refresh the page and try again.';
    } elseif ($postAction === 'save_package' && $loadError === '') {
        $postPackageId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT);
        $postPackageId = ($postPackageId !== false && $postPackageId !== null && $postPackageId > 0)
            ? $postPackageId
            : 0;

        $isCreate = ($mode === 'add');
        $validTarget = $isCreate
            || ($mode === 'edit' && !$notFound && $postPackageId === $package_id && $package_id > 0);

        if (!$validTarget) {
            $formErrors[] = 'Invalid package target for this request.';
        } else {
            $validDestIds = [];
            foreach ($destinations as $dest) {
                $validDestIds[(int) $dest['destination_id']] = true;
            }

            $existingSchedulesById = [];
            foreach ($pkgData['schedules'] as $row) {
                $existingSchedulesById[(int) $row['schedule_id']] = $row;
            }

            $existingItinsById = [];
            foreach ($pkgData['itineraries'] as $row) {
                $existingItinsById[(int) $row['itinerary_id']] = $row;
            }

            $existingIncIds = [];
            foreach ($pkgData['inclusions'] as $row) {
                $existingIncIds[(int) $row['inclusion_id']] = true;
            }

            $existingExcIds = [];
            foreach ($pkgData['exclusions'] as $row) {
                $existingExcIds[(int) $row['inclusion_id']] = true;
            }

            $existingChkIds = [];
            foreach ($pkgData['checklist'] as $row) {
                $existingChkIds[(int) $row['checklist_id']] = true;
            }

            $destinationId        = filter_input(INPUT_POST, 'destination_id', FILTER_VALIDATE_INT);
            $destinationId        = ($destinationId !== false && $destinationId !== null) ? $destinationId : 0;
            $packageTitle         = trim((string) ($_POST['package_title'] ?? ''));
            $description          = trim((string) ($_POST['description'] ?? ''));
            $rawPrice             = trim((string) ($_POST['price'] ?? ''));
            $rawDays              = trim((string) ($_POST['num_days'] ?? ''));
            $rawNights            = trim((string) ($_POST['num_nights'] ?? ''));
            $status               = (string) ($_POST['status'] ?? 'active');
            $vibeDescription      = trim((string) ($_POST['vibe_description'] ?? ''));
            $essentialDescription = trim((string) ($_POST['essential_description'] ?? ''));

            if (!isset($validDestIds[$destinationId])) {
                $formErrors[] = 'Please select a valid destination / nation.';
            }
            if ($packageTitle === '') {
                $formErrors[] = 'Package name is required.';
            } elseif (mb_strlen($packageTitle, 'UTF-8') > 100) {
                $formErrors[] = 'Package name must be 100 characters or fewer.';
            }
            if ($description === '') {
                $formErrors[] = 'Package description is required.';
            }

            $priceFormatted = '';
            if (!preg_match('/^\d+(\.\d{1,2})?$/', $rawPrice) || (float) $rawPrice > 99999999.99) {
                $formErrors[] = 'Price must be a valid non-negative number (up to 2 decimal places).';
            } else {
                $priceFormatted = number_format((float) $rawPrice, 2, '.', '');
            }

            $numDays = filter_var($rawDays, FILTER_VALIDATE_INT);
            if ($numDays === false || $numDays < 1) {
                $formErrors[] = 'Number of days must be a whole number of at least 1.';
                $numDays = 0;
            }

            $numNights = filter_var($rawNights, FILTER_VALIDATE_INT);
            if ($numNights === false || $numNights < 0) {
                $formErrors[] = 'Number of nights must be a whole number of 0 or greater.';
                $numNights = 0;
            }

            if (!in_array($status, ['active', 'archived'], true)) {
                $status = 'active';
            }
            if ($vibeDescription === '') {
                $formErrors[] = 'Vibe and atmosphere description is required.';
            }
            if ($essentialDescription === '') {
                $formErrors[] = 'Wardrobe and essential gear description is required.';
            }

            $validatedSchedules = [];
            $rawSchedules       = is_array($_POST['schedules'] ?? null) ? $_POST['schedules'] : [];

            foreach ($rawSchedules as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $postedSchedId = filter_var($row['schedule_id'] ?? 0, FILTER_VALIDATE_INT);
                $schedId       = ($postedSchedId !== false && isset($existingSchedulesById[$postedSchedId]))
                    ? $postedSchedId
                    : 0;
                $startDate     = trim((string) ($row['start_date'] ?? ''));
                $rawMaxSlots   = trim((string) ($row['max_slots'] ?? ''));

                $existingRow   = $schedId > 0 ? $existingSchedulesById[$schedId] : null;
                $bookedSlots   = $existingRow ? (int) $existingRow['booked_slots'] : 0;
                $inquiryCount  = $existingRow ? (int) $existingRow['inquiry_count'] : 0;

                // Skip completely blank new or unlocked rows
                if ($startDate === '' && $rawMaxSlots === '') {
                    if ($inquiryCount > 0) {
                        $formErrors[] = 'A schedule linked to existing inquiries cannot be left blank.';
                    }
                    continue;
                }

                $dt        = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
                $validDate = ($dt !== false && $dt->format('Y-m-d') === $startDate);
                if (!$validDate) {
                    $formErrors[] = 'Each schedule row must have a valid travel date (YYYY-MM-DD).';
                }

                $maxSlots = filter_var($rawMaxSlots, FILTER_VALIDATE_INT);
                if ($maxSlots === false || $maxSlots < 1) {
                    $formErrors[] = 'Each schedule row must have slots of at least 1.';
                    $maxSlots = 0;
                } elseif ($maxSlots < $bookedSlots) {
                    $formErrors[] = "Schedule ({$startDate}): slots cannot be less than {$bookedSlots} booked.";
                }

                $validatedSchedules[] = [
                    'schedule_id'     => $schedId,
                    'start_date'      => $startDate,
                    'max_slots'       => $maxSlots,
                    'booked_slots'    => $bookedSlots,
                    'remaining_slots' => max(0, $maxSlots - $bookedSlots),
                    'status'          => ($maxSlots > 0 && $bookedSlots >= $maxSlots) ? 'Full' : 'Open',
                    'inquiry_count'   => $inquiryCount,
                ];
            }

            $validatedItineraries = [];
            $rawItineraries       = is_array($_POST['itineraries'] ?? null) ? $_POST['itineraries'] : [];
            $itinFilesGroup       = is_array($_FILES['itinerary_images'] ?? null) ? $_FILES['itinerary_images'] : [];

            foreach ($rawItineraries as $idx => $row) {
                if (!is_array($row)) {
                    continue;
                }

                $postedItinId    = filter_var($row['itinerary_id'] ?? 0, FILTER_VALIDATE_INT);
                $itinId          = ($postedItinId !== false && isset($existingItinsById[$postedItinId]))
                    ? $postedItinId
                    : 0;
                $locationTitle   = trim((string) ($row['location_title'] ?? ''));
                $activityDetails = trim((string) ($row['activity_details'] ?? ''));
                $uploadedFile    = getIndexedUploadedFile($itinFilesGroup, $idx);
                $hasNewFile      = ($uploadedFile !== null && (int) $uploadedFile['error'] !== UPLOAD_ERR_NO_FILE);

                if ($locationTitle === '' && $activityDetails === '' && !$hasNewFile) {
                    continue;
                }

                if ($locationTitle === '') {
                    $formErrors[] = 'Each itinerary stop needs a name.';
                } elseif (mb_strlen($locationTitle, 'UTF-8') > 100) {
                    $formErrors[] = 'Itinerary names must be 100 characters or fewer.';
                }
                if ($activityDetails === '') {
                    $formErrors[] = 'Each itinerary stop needs a description.';
                }

                $existingItinPath = $itinId > 0 ? (string) $existingItinsById[$itinId]['image_path'] : '';

                $validatedItineraries[] = [
                    'form_idx'            => $idx,
                    'itinerary_id'        => $itinId,
                    'location_title'      => $locationTitle,
                    'activity_details'    => $activityDetails,
                    'existing_image_path' => $existingItinPath,
                    'image_path'          => $existingItinPath !== '' ? $existingItinPath : '../assets/images/travel-logo-blue.png',
                ];
            }

            $validateTextList = static function (mixed $rawRows, string $idKey, string $textKey, int $maxLen, string $label, array $validIds) use (&$formErrors): array {
                $items = [];
                if (!is_array($rawRows)) {
                    return $items;
                }

                foreach ($rawRows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $postedId = filter_var($row[$idKey] ?? 0, FILTER_VALIDATE_INT);
                    $id       = ($postedId !== false && isset($validIds[$postedId])) ? $postedId : 0;
                    $text     = trim((string) ($row[$textKey] ?? ''));

                    if ($text === '') {
                        continue;
                    }
                    if (mb_strlen($text, 'UTF-8') > $maxLen) {
                        $formErrors[] = "{$label} entries must be {$maxLen} characters or fewer.";
                    }

                    $items[] = [
                        $idKey   => $id,
                        $textKey => $text,
                    ];
                }

                return $items;
            };

            $validatedInclusions = $validateTextList($_POST['inclusions'] ?? [], 'inclusion_id', 'description', 50, 'Inclusion', $existingIncIds);
            $validatedExclusions = $validateTextList($_POST['exclusions'] ?? [], 'inclusion_id', 'description', 50, 'Exclusion', $existingExcIds);
            $validatedChecklist  = $validateTextList($_POST['checklist'] ?? [], 'checklist_id', 'item_name', 100, 'Bag checklist', $existingChkIds);

            $existingPkgPath = $isCreate ? '' : (string) $pkgData['image_path'];
            $finalPkgImage   = $existingPkgPath;

            if (empty($formErrors)) {
                $pkgUpload = handleImageUpload(
                    is_array($_FILES['package_image'] ?? null) ? $_FILES['package_image'] : null,
                    $existingPkgPath,
                    'pkg'
                );

                if (!$pkgUpload['ok']) {
                    $formErrors[] = 'Package image: ' . $pkgUpload['error'];
                } elseif ($isCreate && !$pkgUpload['uploaded']) {
                    $formErrors[] = 'Please upload a package display image.';
                } else {
                    $finalPkgImage = $pkgUpload['path'];
                    if ($pkgUpload['uploaded']) {
                        $newUploads[] = $pkgUpload['path'];
                    }
                }
            }

            if (empty($formErrors)) {
                foreach ($validatedItineraries as &$it) {
                    $itUpload = handleImageUpload(
                        getIndexedUploadedFile($itinFilesGroup, $it['form_idx']),
                        $it['existing_image_path'],
                        'itin'
                    );

                    if (!$itUpload['ok']) {
                        $formErrors[] = "Itinerary '{$it['location_title']}': " . $itUpload['error'];
                        break;
                    }

                    if ($itUpload['uploaded']) {
                        $newUploads[]     = $itUpload['path'];
                        $it['image_path'] = $itUpload['path'];
                    } elseif ($it['existing_image_path'] === '') {
                        $it['image_path'] = '../assets/images/travel-logo-blue.png';
                    }
                }
                unset($it);
            }

            if (empty($formErrors)) {
                $validatedPkg = [
                    'is_create'             => $isCreate,
                    'package_id'            => $isCreate ? 0 : $package_id,
                    'destination_id'        => $destinationId,
                    'package_title'         => $packageTitle,
                    'description'           => $description,
                    'price'                 => $priceFormatted,
                    'num_days'              => $numDays,
                    'num_nights'            => $numNights,
                    'vibe_description'      => $vibeDescription,
                    'essential_description' => $essentialDescription,
                    'image_path'            => $finalPkgImage,
                    'status'                => $status,
                ];

                $oldFilesToDelete = [];

                try {
                    $pdo->beginTransaction();

                    // 1. Insert or update the parent Packages row (never overwrites is_featured here)
                    if ($validatedPkg['is_create']) {
                        $stmt = $pdo->prepare("
                            INSERT INTO Packages (
                                destination_id,
                                package_title,
                                description,
                                price,
                                num_days,
                                num_nights,
                                vibe_description,
                                essential_description,
                                image_path,
                                status
                            ) VALUES (
                                :destination_id,
                                :package_title,
                                :description,
                                :price,
                                :num_days,
                                :num_nights,
                                :vibe_description,
                                :essential_description,
                                :image_path,
                                :status
                            )
                        ");
                        $stmt->execute([
                            ':destination_id'        => $validatedPkg['destination_id'],
                            ':package_title'         => $validatedPkg['package_title'],
                            ':description'           => $validatedPkg['description'],
                            ':price'                 => $validatedPkg['price'],
                            ':num_days'              => $validatedPkg['num_days'],
                            ':num_nights'            => $validatedPkg['num_nights'],
                            ':vibe_description'      => $validatedPkg['vibe_description'],
                            ':essential_description' => $validatedPkg['essential_description'],
                            ':image_path'            => $validatedPkg['image_path'],
                            ':status'                => $validatedPkg['status'],
                        ]);
                        $targetPkgId = (int) $pdo->lastInsertId();
                    } else {
                        $targetPkgId = $validatedPkg['package_id'];
                        $stmt = $pdo->prepare("
                            UPDATE Packages
                            SET
                                destination_id        = :destination_id,
                                package_title         = :package_title,
                                description           = :description,
                                price                 = :price,
                                num_days              = :num_days,
                                num_nights            = :num_nights,
                                vibe_description      = :vibe_description,
                                essential_description = :essential_description,
                                image_path            = :image_path,
                                status                = :status
                            WHERE package_id = :package_id
                        ");
                        $stmt->execute([
                            ':destination_id'        => $validatedPkg['destination_id'],
                            ':package_title'         => $validatedPkg['package_title'],
                            ':description'           => $validatedPkg['description'],
                            ':price'                 => $validatedPkg['price'],
                            ':num_days'              => $validatedPkg['num_days'],
                            ':num_nights'            => $validatedPkg['num_nights'],
                            ':vibe_description'      => $validatedPkg['vibe_description'],
                            ':essential_description' => $validatedPkg['essential_description'],
                            ':image_path'            => $validatedPkg['image_path'],
                            ':status'                => $validatedPkg['status'],
                            ':package_id'            => $targetPkgId,
                        ]);

                        if (
                            $existingPkgPath !== $validatedPkg['image_path']
                            && str_starts_with($existingPkgPath, '../assets/images/uploads/')
                        ) {
                            $oldFilesToDelete[] = $existingPkgPath;
                        }
                    }

                    // 2. Sync Package_Schedules in place (locks existing rows so booked_slots stays accurate)
                    $keptSchedIds  = [];
                    $lockSchedStmt = $pdo->prepare("
                        SELECT booked_slots
                        FROM Package_Schedules
                        WHERE schedule_id = :schedule_id AND package_id = :package_id
                        FOR UPDATE
                    ");
                    $updSchedStmt = $pdo->prepare("
                        UPDATE Package_Schedules
                        SET start_date = :start_date, max_slots = :max_slots, status = :status
                        WHERE schedule_id = :schedule_id AND package_id = :package_id
                    ");
                    $insSchedStmt = $pdo->prepare("
                        INSERT INTO Package_Schedules (package_id, start_date, max_slots, booked_slots, status)
                        VALUES (:package_id, :start_date, :max_slots, 0, 'Open')
                    ");
                    $delSchedStmt = $pdo->prepare("
                        DELETE FROM Package_Schedules
                        WHERE schedule_id = :schedule_id AND package_id = :package_id
                    ");

                    foreach ($validatedSchedules as $sched) {
                        if ($sched['schedule_id'] > 0) {
                            $lockSchedStmt->execute([
                                ':schedule_id' => $sched['schedule_id'],
                                ':package_id'  => $targetPkgId,
                            ]);
                            $liveBooked = $lockSchedStmt->fetchColumn();
                            if ($liveBooked === false) {
                                continue;
                            }
                            $liveBooked = (int) $liveBooked;
                            if ($sched['max_slots'] < $liveBooked) {
                                throw new RuntimeException(
                                    "Schedule ({$sched['start_date']}): slots cannot be less than {$liveBooked} booked."
                                );
                            }

                            $updSchedStmt->execute([
                                ':start_date'  => $sched['start_date'],
                                ':max_slots'   => $sched['max_slots'],
                                ':status'      => ($liveBooked >= $sched['max_slots']) ? 'Full' : 'Open',
                                ':schedule_id' => $sched['schedule_id'],
                                ':package_id'  => $targetPkgId,
                            ]);
                            $keptSchedIds[$sched['schedule_id']] = true;
                        } else {
                            $insSchedStmt->execute([
                                ':package_id' => $targetPkgId,
                                ':start_date' => $sched['start_date'],
                                ':max_slots'  => $sched['max_slots'],
                            ]);
                        }
                    }

                    foreach (array_keys($existingSchedulesById) as $oldSchedId) {
                        if (!isset($keptSchedIds[$oldSchedId])) {
                            $delSchedStmt->execute([
                                ':schedule_id' => $oldSchedId,
                                ':package_id'  => $targetPkgId,
                            ]);
                        }
                    }

                    // 3. Sync Itineraries
                    $keptItinIds = [];
                    $updItinStmt = $pdo->prepare("
                        UPDATE Itineraries
                        SET location_title = :location_title, activity_details = :activity_details, image_path = :image_path
                        WHERE itinerary_id = :itinerary_id AND package_id = :package_id
                    ");
                    $insItinStmt = $pdo->prepare("
                        INSERT INTO Itineraries (package_id, location_title, activity_details, image_path)
                        VALUES (:package_id, :location_title, :activity_details, :image_path)
                    ");
                    $delItinStmt = $pdo->prepare("
                        DELETE FROM Itineraries
                        WHERE itinerary_id = :itinerary_id AND package_id = :package_id
                    ");

                    foreach ($validatedItineraries as $it) {
                        if ($it['itinerary_id'] > 0) {
                            $updItinStmt->execute([
                                ':location_title'   => $it['location_title'],
                                ':activity_details' => $it['activity_details'],
                                ':image_path'       => $it['image_path'],
                                ':itinerary_id'     => $it['itinerary_id'],
                                ':package_id'       => $targetPkgId,
                            ]);
                            $keptItinIds[$it['itinerary_id']] = true;

                            if (
                                $it['existing_image_path'] !== $it['image_path']
                                && str_starts_with($it['existing_image_path'], '../assets/images/uploads/')
                            ) {
                                $oldFilesToDelete[] = $it['existing_image_path'];
                            }
                        } else {
                            $insItinStmt->execute([
                                ':package_id'       => $targetPkgId,
                                ':location_title'   => $it['location_title'],
                                ':activity_details' => $it['activity_details'],
                                ':image_path'       => $it['image_path'],
                            ]);
                        }
                    }

                    foreach ($existingItinsById as $oldItinId => $oldItinRow) {
                        if (!isset($keptItinIds[$oldItinId])) {
                            $delItinStmt->execute([
                                ':itinerary_id' => $oldItinId,
                                ':package_id'   => $targetPkgId,
                            ]);
                            $oldPath = (string) ($oldItinRow['image_path'] ?? '');
                            if (str_starts_with($oldPath, '../assets/images/uploads/')) {
                                $oldFilesToDelete[] = $oldPath;
                            }
                        }
                    }

                    // 4. Sync Package_Inclusions ('inclusion' and 'exclusion' scoped separately)
                    $updIncStmt = $pdo->prepare("
                        UPDATE Package_Inclusions
                        SET description = :description
                        WHERE inclusion_id = :inclusion_id AND package_id = :package_id AND item_type = :item_type
                    ");
                    $insIncStmt = $pdo->prepare("
                        INSERT INTO Package_Inclusions (package_id, item_type, description)
                        VALUES (:package_id, :item_type, :description)
                    ");
                    $delIncStmt = $pdo->prepare("
                        DELETE FROM Package_Inclusions
                        WHERE inclusion_id = :inclusion_id AND package_id = :package_id AND item_type = :item_type
                    ");

                    $incGroups = [
                        ['type' => 'inclusion', 'items' => $validatedInclusions, 'existing' => $existingIncIds],
                        ['type' => 'exclusion', 'items' => $validatedExclusions, 'existing' => $existingExcIds],
                    ];

                    foreach ($incGroups as $group) {
                        $keptIds = [];
                        foreach ($group['items'] as $entry) {
                            if ($entry['inclusion_id'] > 0) {
                                $updIncStmt->execute([
                                    ':description'  => $entry['description'],
                                    ':inclusion_id' => $entry['inclusion_id'],
                                    ':package_id'   => $targetPkgId,
                                    ':item_type'    => $group['type'],
                                ]);
                                $keptIds[$entry['inclusion_id']] = true;
                            } else {
                                $insIncStmt->execute([
                                    ':package_id'  => $targetPkgId,
                                    ':item_type'   => $group['type'],
                                    ':description' => $entry['description'],
                                ]);
                            }
                        }

                        foreach (array_keys($group['existing']) as $oldIncId) {
                            if (!isset($keptIds[$oldIncId])) {
                                $delIncStmt->execute([
                                    ':inclusion_id' => $oldIncId,
                                    ':package_id'   => $targetPkgId,
                                    ':item_type'    => $group['type'],
                                ]);
                            }
                        }
                    }

                    // 5. Sync Package_Checklist
                    $keptChkIds = [];
                    $updChkStmt = $pdo->prepare("
                        UPDATE Package_Checklist
                        SET item_name = :item_name
                        WHERE checklist_id = :checklist_id AND package_id = :package_id
                    ");
                    $insChkStmt = $pdo->prepare("
                        INSERT INTO Package_Checklist (package_id, item_name)
                        VALUES (:package_id, :item_name)
                    ");
                    $delChkStmt = $pdo->prepare("
                        DELETE FROM Package_Checklist
                        WHERE checklist_id = :checklist_id AND package_id = :package_id
                    ");

                    foreach ($validatedChecklist as $entry) {
                        if ($entry['checklist_id'] > 0) {
                            $updChkStmt->execute([
                                ':item_name'    => $entry['item_name'],
                                ':checklist_id' => $entry['checklist_id'],
                                ':package_id'   => $targetPkgId,
                            ]);
                            $keptChkIds[$entry['checklist_id']] = true;
                        } else {
                            $insChkStmt->execute([
                                ':package_id' => $targetPkgId,
                                ':item_name'  => $entry['item_name'],
                            ]);
                        }
                    }

                    foreach (array_keys($existingChkIds) as $oldChkId) {
                        if (!isset($keptChkIds[$oldChkId])) {
                            $delChkStmt->execute([
                                ':checklist_id' => $oldChkId,
                                ':package_id'   => $targetPkgId,
                            ]);
                        }
                    }

                    $pdo->commit();

                    if (!empty($oldFilesToDelete)) {
                        cleanupUploadedFiles($oldFilesToDelete);
                    }

                    $_SESSION['pkg_flash'] = [
                        'type'    => 'success',
                        'message' => $validatedPkg['is_create']
                            ? 'Package added successfully.'
                            : 'Package changes saved successfully.',
                    ];

                    header("Location: package-management-view.php?id={$targetPkgId}&mode=view");
                    exit;
                } catch (PDOException|RuntimeException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    cleanupUploadedFiles($newUploads);
                    $newUploads = [];

                    if ($e instanceof RuntimeException) {
                        $formErrors[] = $e->getMessage();
                    } elseif (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1451) {
                        $formErrors[] = 'One of the removed schedules is linked to an existing package inquiry and could not be deleted.';
                    } else {
                        error_log('Save package transaction failed: ' . $e->getMessage());
                        $formErrors[] = 'Could not save package changes. Please try again.';
                    }

                    // Restore submitted text values while reverting itinerary image previews to DB paths
                    $pkgData['destination_id']        = $destinationId;
                    $pkgData['package_title']         = $packageTitle;
                    $pkgData['description']           = $description;
                    $pkgData['price']                 = $priceFormatted;
                    $pkgData['num_days']              = $numDays;
                    $pkgData['num_nights']            = $numNights;
                    $pkgData['vibe_description']      = $vibeDescription;
                    $pkgData['essential_description'] = $essentialDescription;
                    $pkgData['status']                = $status;
                    $pkgData['schedules']             = $validatedSchedules;
                    $pkgData['itineraries']           = array_map(static function (array $it): array {
                        $it['image_path'] = $it['existing_image_path'] !== ''
                            ? $it['existing_image_path']
                            : '../assets/images/travel-logo-blue.png';
                        return $it;
                    }, $validatedItineraries);
                    $pkgData['inclusions']            = $validatedInclusions;
                    $pkgData['exclusions']            = $validatedExclusions;
                    $pkgData['checklist']             = $validatedChecklist;
                }
            } else {
                cleanupUploadedFiles($newUploads);
                $newUploads = [];

                $pkgData['destination_id']        = $destinationId;
                $pkgData['package_title']         = $packageTitle;
                $pkgData['description']           = $description;
                $pkgData['price']                 = $priceFormatted;
                $pkgData['num_days']              = $numDays > 0 ? $numDays : '';
                $pkgData['num_nights']            = $rawNights !== '' && $numNights >= 0 ? $numNights : '';
                $pkgData['vibe_description']      = $vibeDescription;
                $pkgData['essential_description'] = $essentialDescription;
                $pkgData['status']                = $status;
                $pkgData['schedules']             = $validatedSchedules;
                $pkgData['itineraries']           = $validatedItineraries;
                $pkgData['inclusions']            = $validatedInclusions;
                $pkgData['exclusions']            = $validatedExclusions;
                $pkgData['checklist']             = $validatedChecklist;
            }
        }
    } elseif ($postAction === 'toggle_pin' && $loadError === '') {
        $postPackageId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT);
        $postPackageId = ($postPackageId !== false && $postPackageId !== null && $postPackageId > 0)
            ? $postPackageId
            : 0;

        if ($mode !== 'edit' || $notFound || $postPackageId !== $package_id || $package_id <= 0) {
            $formErrors[] = 'Invalid package target for pinning.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT is_featured
                    FROM Packages
                    WHERE package_id = :package_id
                    FOR UPDATE
                ");
                $stmt->execute([':package_id' => $package_id]);
                $currentFeatured = $stmt->fetchColumn();

                if ($currentFeatured === false) {
                    $pdo->rollBack();
                    $formErrors[] = 'Package not found.';
                } else {
                    $newFeatured = ((int) $currentFeatured === 1) ? 0 : 1;

                    $upd = $pdo->prepare("
                        UPDATE Packages
                        SET is_featured = :is_featured
                        WHERE package_id = :package_id
                    ");
                    $upd->execute([
                        ':is_featured' => $newFeatured,
                        ':package_id'  => $package_id,
                    ]);

                    $pdo->commit();

                    $_SESSION['pkg_flash'] = [
                        'type'    => 'success',
                        'message' => $newFeatured === 1
                            ? 'Package pinned as featured.'
                            : 'Package unpinned.',
                    ];

                    header("Location: package-management-view.php?id={$package_id}&mode=edit");
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Toggle pin failed: ' . $e->getMessage());
                $formErrors[] = 'Could not update pin status. Please try again.';
            }
        }
    } elseif ($postAction === 'delete_package' && $loadError === '') {
        $postPackageId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT);
        $postPackageId = ($postPackageId !== false && $postPackageId !== null && $postPackageId > 0)
            ? $postPackageId
            : 0;

        if ($mode !== 'edit' || $notFound || $postPackageId !== $package_id || $package_id <= 0) {
            $formErrors[] = 'Invalid package target for deletion.';
        } else {
            $filesToDelete = [];

            try {
                $pdo->beginTransaction();

                // 1. Lock the package row before checking linked inquiries
                $stmt = $pdo->prepare("
                    SELECT package_title, image_path
                    FROM Packages
                    WHERE package_id = :package_id
                    FOR UPDATE
                ");
                $stmt->execute([':package_id' => $package_id]);
                $pkgToDelete = $stmt->fetch();

                if (!$pkgToDelete) {
                    $pdo->rollBack();
                    $formErrors[] = 'Package not found or already deleted.';
                } else {
                    // 2. Re-check linked inquiries on the server (never trust JS alone)
                    $inqStmt = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM Package_Inquiries
                        WHERE package_id = :package_id
                    ");
                    $inqStmt->execute([':package_id' => $package_id]);
                    $liveInquiryCount = (int) $inqStmt->fetchColumn();

                    if ($liveInquiryCount > 0) {
                        $pdo->rollBack();
                        $inquiryCount = $liveInquiryCount;
                        $noun         = $liveInquiryCount === 1 ? 'inquiry' : 'inquiries';
                        $formErrors[] = "Cannot delete this package because it is linked to {$liveInquiryCount} existing {$noun}. Set its status to Archived instead.";
                    } else {
                        // 3. Gather uploaded image paths to delete after commit
                        $pkgImgPath = (string) ($pkgToDelete['image_path'] ?? '');
                        if (str_starts_with($pkgImgPath, '../assets/images/uploads/')) {
                            $filesToDelete[] = $pkgImgPath;
                        }

                        $itinImgStmt = $pdo->prepare("
                            SELECT image_path
                            FROM Itineraries
                            WHERE package_id = :package_id
                        ");
                        $itinImgStmt->execute([':package_id' => $package_id]);
                        foreach ($itinImgStmt->fetchAll(PDO::FETCH_COLUMN) as $itinPath) {
                            $itinPath = (string) $itinPath;
                            if (str_starts_with($itinPath, '../assets/images/uploads/')) {
                                $filesToDelete[] = $itinPath;
                            }
                        }

                        // 4. Delete package (child tables cascade automatically)
                        $delStmt = $pdo->prepare("
                            DELETE FROM Packages
                            WHERE package_id = :package_id
                        ");
                        $delStmt->execute([':package_id' => $package_id]);

                        $pdo->commit();

                        // 5. Remove files only after DB commit succeeds
                        if (!empty($filesToDelete)) {
                            cleanupUploadedFiles($filesToDelete);
                        }

                        $_SESSION['pkg_flash'] = [
                            'type'    => 'success',
                            'message' => "Package '{$pkgToDelete['package_title']}' deleted.",
                        ];

                        header('Location: package-management.php');
                        exit;
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1451) {
                    $formErrors[] = 'Cannot delete this package because it is referenced by existing records. Set its status to Archived instead.';
                } else {
                    error_log('Delete package failed: ' . $e->getMessage());
                    $formErrors[] = 'Could not delete this package. Please try again.';
                }
            }
        }
    }
}

if ($notFound && $loadError === '') {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - <?= $mode === 'add' ? 'Add Package' : 'Package Details' ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: #173B61;
            background-color: #F6F8FA;
        }
        .admin-navbar {
            background-color: #FFFFFF;
            padding: 12px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #ECECE0;
        }
        .admin-logo img {
            height: 46px;
            width: auto;
            display: block;
        }
        .admin-nav-right {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .view-site-link {
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
        }
        .admin-user-box {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            line-height: 1.25;
        }
        .admin-role-name {
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
        }
        .admin-signout {
            color: #4A77A8;
            font-size: 0.74rem;
            text-decoration: none;
        }
        .pkg-view-canvas {
            min-height: calc(100vh - 71px);
            padding: 28px 16px 52px;
            background:
                linear-gradient(rgba(255, 255, 255, 0.45), rgba(255, 255, 255, 0.55)),
                url('../assets/images/home-bg.png') center/cover no-repeat fixed;
        }
        .pkg-detail-card {
            max-width: 860px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #DCE6F0;
            box-shadow: 0 10px 28px rgba(23, 59, 97, 0.08);
            padding: 28px 34px;
            box-sizing: border-box;
        }
        .pkg-detail-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .pkg-detail-title {
            margin: 0;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.55rem;
            font-weight: 700;
            color: #173B61;
        }
        .pkg-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-pin-header {
            background: #F4F7FA;
            border: 1px solid #C9D8E6;
            color: #173B61;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-pin-header.is-pinned {
            background: #FCE39A;
            border-color: #F3D172;
        }
        .pkg-close-btn {
            text-decoration: none;
            color: #173B61;
            font-size: 1.35rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
        }
        .pkg-close-btn:hover {
            background: #F3F6FA;
        }
        .pkg-section-box {
            border: 1px solid #C9D8E6;
            border-radius: 10px;
            padding: 18px 22px;
            margin-bottom: 18px;
            background: #FFFFFF;
        }
        .pkg-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .pkg-section-title {
            margin: 0;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: #173B61;
        }
        .pkg-grid-2 {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 18px 24px;
            align-items: start;
        }
        .pkg-duration-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .pkg-status-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 4px;
            padding: 8px 12px;
            border: 1px solid #DCE6F0;
            border-radius: 8px;
            background: #F8FAFC;
        }
        .pkg-status-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #173B61;
        }
        .btn-status-toggle {
            border: 1px solid #C9D8E6;
            border-radius: 6px;
            padding: 5px 14px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            background: #E2E8F0;
            color: #475569;
        }
        .btn-status-toggle.is-active {
            background: #173B61;
            border-color: #173B61;
            color: #FFFFFF;
        }
        .btn-status-toggle:disabled {
            cursor: default;
            opacity: 0.9;
        }
        .pkg-field {
            margin-bottom: 12px;
        }
        .pkg-field:last-child {
            margin-bottom: 0;
        }
        .pkg-field label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: #173B61;
            margin-bottom: 5px;
        }
        .pkg-field input,
        .pkg-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 9px 12px;
            border: 1px solid #C9D8E6;
            border-radius: 7px;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            color: #334155;
            background: #FFFFFF;
        }
        .pkg-field input::placeholder,
        .pkg-field textarea::placeholder,
        .cell-input::placeholder {
            color: #94A3B8;
        }
        .pkg-field input[readonly],
        .pkg-field textarea[readonly] {
            background: #F8FAFC;
            color: #475569;
            resize: none;
        }
        .pkg-field textarea:not([readonly]) {
            min-height: 92px;
            resize: vertical;
        }
        .pkg-field input[type="number"]::-webkit-outer-spin-button,
        .pkg-field input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .pkg-field input[type="number"] {
            -moz-appearance: textfield;
        }
        .pkg-preview-box {
            border: 1px solid #C9D8E6;
            border-radius: 8px;
            height: 215px;
            overflow: hidden;
            background: #EBF2F7;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pkg-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .btn-change-img {
            margin-top: 10px;
            width: 100%;
            background: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-add-row {
            background: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            cursor: pointer;
            line-height: 1.2;
        }
        .btn-del-row {
            background: transparent;
            border: none;
            color: #B45309;
            font-size: 0.95rem;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
        }
        .btn-del-row:hover {
            background: #FEF3C7;
        }
        .avail-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            border: 1px solid #DCE6F0;
            border-radius: 8px;
            overflow: hidden;
        }
        .avail-table th {
            background: #EBF2F7;
            color: #1E4E79;
            text-align: left;
            padding: 10px 14px;
            font-weight: 700;
        }
        .avail-table td {
            padding: 8px 12px;
            border-bottom: 1px solid #EDF2F7;
            color: #334155;
            background: #FFFFFF;
        }
        .avail-table tr:last-child td {
            border-bottom: none;
        }
        .cell-input {
            width: 100%;
            box-sizing: border-box;
            padding: 6px 8px;
            border: 1px solid #C9D8E6;
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            color: #334155;
            background: #FFFFFF;
        }
        .cell-input[readonly] {
            border-color: transparent;
            background: transparent;
            padding-left: 0;
        }
        .itin-card {
            border: 1px solid #DCE6F0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 14px;
            background: #FAFCFE;
        }
        .itin-card:last-child {
            margin-bottom: 0;
        }
        .itin-card-top {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 6px;
            min-height: 20px;
        }
        .itin-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 16px 20px;
            align-items: start;
        }
        .itin-preview-box {
            border: 1px solid #C9D8E6;
            border-radius: 8px;
            height: 170px;
            overflow: hidden;
            background: #EBF2F7;
        }
        .itin-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .pkg-footer-bar {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 18px;
        }
        .pkg-footer-bar:empty {
            display: none;
            margin-top: 0;
        }
        .btn-pkg-primary {
            background: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 22px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-pkg-secondary {
            background: #FFFFFF;
            border: 1px solid #C9D8E6;
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 20px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }
        .hidden-file-input {
            display: none;
        }
        .pkg-field select {
            width: 100%;
            box-sizing: border-box;
            padding: 9px 12px;
            border: 1px solid #C9D8E6;
            border-radius: 7px;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            color: #334155;
            background: #FFFFFF;
        }
        .pkg-field select:disabled {
            background: #F8FAFC;
            color: #475569;
        }
        .pkg-alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.83rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .pkg-alert-success {
            background: #E6F7EE;
            border: 1px solid #B7E4CC;
            color: #16653E;
        }
        .pkg-alert-error {
            background: #FDECEA;
            border: 1px solid #F4C7C3;
            color: #7A2323;
        }
        .pkg-meta-hint {
            display: block;
            margin-top: 3px;
            font-size: 0.72rem;
            color: #64748B;
        }
        .btn-del-row:disabled {
            opacity: 0.35;
            cursor: not-allowed;
        }
        .btn-del-row:disabled:hover {
            background: transparent;
        }
        .btn-pkg-danger {
            background: #FDECEA;
            border: 1px solid #F4C7C3;
            color: #7A2323;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 22px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-pkg-danger:hover {
            background: #FADBD8;
        }
        .pkg-not-found {
            text-align: center;
            padding: 36px 20px;
        }
        .pkg-not-found p {
            color: #475569;
            font-size: 0.9rem;
            margin: 10px 0 20px;
        }
        .btn-pkg-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        @media (max-width: 760px) {
            .pkg-detail-card {
                padding: 20px 16px;
            }
            .pkg-grid-2,
            .pkg-duration-grid,
            .itin-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <header class="admin-navbar">
        <a href="overview.php" class="admin-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="admin-nav-right">
            <a href="../home.php" class="view-site-link">View website</a>
            <div class="admin-user-box">
                <span class="admin-role-name"><?= htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8') ?></span>
                <a href="logout.php" class="admin-signout">Sign out</a>
            </div>
        </div>
    </header>

    <main class="pkg-view-canvas">
        <div class="pkg-detail-card">
            <?php if ($loadError !== ''): ?>
                <div class="pkg-not-found">
                    <h1 class="pkg-detail-title">Unable to Load Package</h1>
                    <p><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="package-management.php" class="btn-pkg-primary">Back to Manage Packages</a>
                </div>

            <?php elseif ($notFound): ?>
                <div class="pkg-not-found">
                    <h1 class="pkg-detail-title">Package Not Found</h1>
                    <p>The requested package does not exist or may have been removed.</p>
                    <a href="package-management.php" class="btn-pkg-primary">Back to Manage Packages</a>
                </div>

            <?php else: ?>
                <?php
                    $isActive = ($pkgData['status'] === 'active');
                    $isPinned = ((int) $pkgData['is_featured'] === 1);

                    $priceDisplay = '';
                    if ($pkgData['price'] !== '') {
                        if ($isEditable) {
                            $pFloat = (float) $pkgData['price'];
                            $priceDisplay = (fmod($pFloat, 1.0) === 0.0)
                                ? number_format($pFloat, 0, '.', '')
                                : number_format($pFloat, 2, '.', '');
                        } else {
                            $priceDisplay = formatPhp($pkgData['price']);
                        }
                    }

                    $destLabel = $pkgData['nation_name'];
                    if ($pkgData['nation_title'] !== '') {
                        $destLabel .= ' — ' . $pkgData['nation_title'];
                    }

                    $scheduleRows = $pkgData['schedules'];
                    $itinRows     = $pkgData['itineraries'];
                    $incRows      = $pkgData['inclusions'];
                    $excRows      = $pkgData['exclusions'];
                    $chkRows      = $pkgData['checklist'];

                    if ($mode === 'add') {
                        if (empty($scheduleRows)) {
                            $scheduleRows[] = [
                                'schedule_id'     => 0,
                                'start_date'      => '',
                                'max_slots'       => '',
                                'booked_slots'    => 0,
                                'remaining_slots' => '',
                                'status'          => 'Open',
                                'inquiry_count'   => 0,
                            ];
                        }
                        if (empty($itinRows)) {
                            $itinRows[] = [
                                'itinerary_id'     => 0,
                                'location_title'   => '',
                                'activity_details' => '',
                                'image_path'       => '../assets/images/travel-logo-blue.png',
                            ];
                        }
                        if (empty($incRows)) {
                            $incRows[] = ['inclusion_id' => 0, 'description' => ''];
                        }
                        if (empty($excRows)) {
                            $excRows[] = ['inclusion_id' => 0, 'description' => ''];
                        }
                        if (empty($chkRows)) {
                            $chkRows[] = ['checklist_id' => 0, 'item_name' => ''];
                        }
                    }
                ?>

                <div class="pkg-detail-header">
                    <h1 class="pkg-detail-title" id="pkgHeading">
                        <?= $mode === 'add' ? 'Add Package' : 'Package Details' ?>
                    </h1>
                    <div class="pkg-header-actions">
                        <?php if ($mode === 'edit'): ?>
                            <form method="POST" action="" id="pinForm" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="toggle_pin">
                                <input type="hidden" name="package_id" value="<?= $package_id ?>">
                                <button type="submit" class="btn-pin-header <?= $isPinned ? 'is-pinned' : '' ?>" id="pkgPinBtn">
                                    <?= $isPinned ? 'Pinned' : 'Pin' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        <a href="package-management.php" class="pkg-close-btn" aria-label="Back to Manage Packages">&times;</a>
                    </div>
                </div>

                <?php if ($flash): ?>
                    <?php $flashClass = ($flash['type'] ?? '') === 'error' ? 'pkg-alert-error' : 'pkg-alert-success'; ?>
                    <div class="pkg-alert <?= $flashClass ?>" role="alert">
                        <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($formErrors)): ?>
                    <div class="pkg-alert pkg-alert-error" role="alert">
                        <ul style="margin:0; padding-left:18px;">
                            <?php foreach ($formErrors as $err): ?>
                                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($isEditable && empty($destinations)): ?>
                    <div class="pkg-alert pkg-alert-error" role="alert">
                        No destinations found in the database. Add at least one row to the Destinations table before saving a package.
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data" id="packageForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="save_package">
                    <input type="hidden" name="package_id" value="<?= $package_id ?>">

                    <!-- PACKAGE INFORMATION -->
                    <section class="pkg-section-box">
                        <div class="pkg-section-header">
                            <h2 class="pkg-section-title">Package Information</h2>
                        </div>
                        <div class="pkg-grid-2">
                            <div>
                                <div class="pkg-field">
                                    <label for="pkgDestination">Destination / Nation*</label>
                                    <?php if ($isEditable): ?>
                                        <select id="pkgDestination" name="destination_id" required>
                                            <option value="">Select destination</option>
                                            <?php foreach ($destinations as $dest): ?>
                                                <?php
                                                    $destId   = (int) $dest['destination_id'];
                                                    $selected = ($destId === (int) $pkgData['destination_id']) ? 'selected' : '';
                                                    $label    = (string) $dest['nation_name'];
                                                    if (trim((string) $dest['nation_title']) !== '') {
                                                        $label .= ' — ' . $dest['nation_title'];
                                                    }
                                                ?>
                                                <option value="<?= $destId ?>" <?= $selected ?>>
                                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input type="text" id="pkgDestination" value="<?= htmlspecialchars($destLabel, ENT_QUOTES, 'UTF-8') ?>" readonly>
                                    <?php endif; ?>
                                </div>

                                <div class="pkg-field">
                                    <label for="pkgName">Package Name*</label>
                                    <input
                                        type="text"
                                        id="pkgName"
                                        name="package_title"
                                        maxlength="100"
                                        placeholder="Name package"
                                        value="<?= htmlspecialchars($pkgData['package_title'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $isEditable ? 'required' : 'readonly' ?>
                                    >
                                </div>

                                <div class="pkg-field">
                                    <label for="pkgDesc">Description*</label>
                                    <textarea
                                        id="pkgDesc"
                                        name="description"
                                        placeholder="Describe package"
                                        <?= $isEditable ? 'required' : 'readonly' ?>
                                    ><?= htmlspecialchars($pkgData['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="pkg-field">
                                    <label for="pkgPrice">Price (PHP)*</label>
                                    <?php if ($isEditable): ?>
                                        <input
                                            type="number"
                                            id="pkgPrice"
                                            name="price"
                                            step="0.01"
                                            min="0"
                                            placeholder="e.g. 18000"
                                            value="<?= htmlspecialchars($priceDisplay, ENT_QUOTES, 'UTF-8') ?>"
                                            required
                                        >
                                    <?php else: ?>
                                        <input
                                            type="text"
                                            id="pkgPrice"
                                            value="<?= htmlspecialchars($priceDisplay, ENT_QUOTES, 'UTF-8') ?>"
                                            readonly
                                        >
                                    <?php endif; ?>
                                </div>

                                <div class="pkg-duration-grid">
                                    <div class="pkg-field">
                                        <label for="pkgDays">Number of Days*</label>
                                        <input
                                            type="number"
                                            id="pkgDays"
                                            name="num_days"
                                            min="1"
                                            step="1"
                                            placeholder="Days"
                                            value="<?= htmlspecialchars((string) $pkgData['num_days'], ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $isEditable ? 'required' : 'readonly' ?>
                                        >
                                    </div>
                                    <div class="pkg-field">
                                        <label for="pkgNights">Number of Nights*</label>
                                        <input
                                            type="number"
                                            id="pkgNights"
                                            name="num_nights"
                                            min="0"
                                            step="1"
                                            placeholder="Nights"
                                            value="<?= htmlspecialchars((string) $pkgData['num_nights'], ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $isEditable ? 'required' : 'readonly' ?>
                                        >
                                    </div>
                                </div>

                                <div class="pkg-status-row">
                                    <span class="pkg-status-label">Package Status</span>
                                    <input type="hidden" id="pkgStatusInput" name="status" value="<?= $isActive ? 'active' : 'archived' ?>">
                                    <button
                                        type="button"
                                        class="btn-status-toggle <?= $isActive ? 'is-active' : '' ?>"
                                        id="pkgStatusBtn"
                                        <?= $isEditable ? '' : 'disabled' ?>
                                    >
                                        <?= $isActive ? 'Active' : 'Archived' ?>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <div class="pkg-field">
                                    <label>Package Display Image*</label>
                                    <div class="pkg-preview-box">
                                        <img
                                            id="pkgPreviewImg"
                                            src="<?= htmlspecialchars($pkgData['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars(($pkgData['package_title'] ?: 'Package') . ' Display Preview', ENT_QUOTES, 'UTF-8') ?>"
                                            onerror="this.onerror=null;this.src='../assets/images/travel-logo-blue.png';"
                                        >
                                    </div>
                                    <?php if ($isEditable): ?>
                                        <input type="hidden" name="existing_image_path" value="<?= $mode === 'add' ? '' : htmlspecialchars($pkgData['image_path'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="file" id="pkgImageFile" name="package_image" class="hidden-file-input" accept="image/png,image/jpeg,image/webp">
                                        <button type="button" class="btn-change-img" id="btnChangePkgImg">Change Image</button>
                                        <span class="pkg-meta-hint">PNG, JPEG, or WebP. Existing image is kept if left unchanged.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- BOOKING AVAILABILITY -->
                    <section class="pkg-section-box">
                        <div class="pkg-section-header">
                            <h2 class="pkg-section-title">Booking Availability</h2>
                            <?php if ($isEditable): ?>
                                <button type="button" class="btn-add-row" id="btnAddSchedule">+</button>
                            <?php endif; ?>
                        </div>
                        <table class="avail-table">
                            <thead>
                                <tr>
                                    <th>Package Travel Date</th>
                                    <th>Slots</th>
                                    <th>Remaining Slots</th>
                                    <?php if ($isEditable): ?>
                                        <th style="width:44px;"></th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="availBody" data-next-index="<?= count($scheduleRows) ?>">
                                <?php if (empty($scheduleRows)): ?>
                                    <?php if (!$isEditable): ?>
                                        <tr><td colspan="3">No availability records.</td></tr>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php foreach ($scheduleRows as $idx => $sched): ?>
                                        <?php
                                            $schedId     = (int) $sched['schedule_id'];
                                            $bookedSlots = (int) $sched['booked_slots'];
                                            $isLocked    = ((int) $sched['inquiry_count'] > 0);
                                            $minSlots    = max(1, $bookedSlots);
                                            $remDisplay  = ($sched['remaining_slots'] === '') ? '—' : (string) $sched['remaining_slots'];
                                            $dateObj     = DateTimeImmutable::createFromFormat('Y-m-d', (string) $sched['start_date']);
                                            $dateLabel   = $dateObj ? $dateObj->format('F d, Y') : (string) $sched['start_date'];
                                        ?>
                                        <?php if (!$isEditable): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                                <td>
                                                    <?= htmlspecialchars((string) $sched['max_slots'], ENT_QUOTES, 'UTF-8') ?>
                                                    <?php if ($bookedSlots > 0): ?>
                                                        <span class="pkg-meta-hint"><?= $bookedSlots ?> booked</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($remDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                                            </tr>
                                        <?php else: ?>
                                            <tr data-booked="<?= $bookedSlots ?>">
                                                <td>
                                                    <input type="hidden" name="schedules[<?= $idx ?>][schedule_id]" value="<?= $schedId ?>">
                                                    <input
                                                        type="date"
                                                        class="cell-input avail-date"
                                                        name="schedules[<?= $idx ?>][start_date]"
                                                        value="<?= htmlspecialchars((string) $sched['start_date'], ENT_QUOTES, 'UTF-8') ?>"
                                                    >
                                                </td>
                                                <td>
                                                    <input
                                                        type="number"
                                                        class="cell-input avail-slots"
                                                        name="schedules[<?= $idx ?>][max_slots]"
                                                        min="<?= $minSlots ?>"
                                                        step="1"
                                                        placeholder="Slots"
                                                        value="<?= htmlspecialchars((string) $sched['max_slots'], ENT_QUOTES, 'UTF-8') ?>"
                                                    >
                                                    <?php if ($bookedSlots > 0): ?>
                                                        <span class="pkg-meta-hint"><?= $bookedSlots ?> booked</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="avail-rem-display"><?= htmlspecialchars($remDisplay, ENT_QUOTES, 'UTF-8') ?></span>
                                                </td>
                                                <td style="text-align:right;">
                                                    <button
                                                        type="button"
                                                        class="btn-del-row btn-del-schedule"
                                                        title="<?= $isLocked ? 'Cannot remove: linked to existing package inquiries' : 'Remove schedule' ?>"
                                                        <?= $isLocked ? 'disabled' : '' ?>
                                                    >&#128465;</button>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </section>

                    <!-- ITINERARIES -->
                    <section class="pkg-section-box">
                        <div class="pkg-section-header">
                            <h2 class="pkg-section-title">Itineraries</h2>
                            <?php if ($isEditable): ?>
                                <button type="button" class="btn-add-row" id="btnAddItinerary">+</button>
                            <?php endif; ?>
                        </div>
                        <div id="itinerariesList" data-next-index="<?= count($itinRows) ?>">
                            <?php if (empty($itinRows) && !$isEditable): ?>
                                <p style="margin:0; font-size:0.84rem; color:#64748B;">No itinerary stops yet.</p>
                            <?php else: ?>
                                <?php foreach ($itinRows as $idx => $it): ?>
                                    <?php $itinId = (int) $it['itinerary_id']; ?>
                                    <div class="itin-card">
                                        <?php if ($isEditable): ?>
                                            <input type="hidden" name="itineraries[<?= $idx ?>][itinerary_id]" value="<?= $itinId ?>">
                                            <input type="hidden" name="itineraries[<?= $idx ?>][existing_image_path]" value="<?= $itinId === 0 ? '' : htmlspecialchars((string) $it['image_path'], ENT_QUOTES, 'UTF-8') ?>">
                                            <div class="itin-card-top">
                                                <button type="button" class="btn-del-row btn-del-itinerary" title="Remove itinerary">&#128465;</button>
                                            </div>
                                        <?php endif; ?>
                                        <div class="itin-grid">
                                            <div>
                                                <div class="pkg-field">
                                                    <label>Itinerary Name*</label>
                                                    <input
                                                        type="text"
                                                        name="itineraries[<?= $idx ?>][location_title]"
                                                        maxlength="100"
                                                        placeholder="Name itinerary"
                                                        value="<?= htmlspecialchars((string) $it['location_title'], ENT_QUOTES, 'UTF-8') ?>"
                                                        <?= $isEditable ? '' : 'readonly' ?>
                                                    >
                                                </div>
                                                <div class="pkg-field">
                                                    <label>Description*</label>
                                                    <textarea
                                                        name="itineraries[<?= $idx ?>][activity_details]"
                                                        placeholder="Describe itinerary"
                                                        <?= $isEditable ? '' : 'readonly' ?>
                                                    ><?= htmlspecialchars((string) $it['activity_details'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="pkg-field">
                                                    <label>Itinerary Preview</label>
                                                    <div class="itin-preview-box">
                                                        <img
                                                            class="itin-preview-img"
                                                            src="<?= htmlspecialchars((string) $it['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                                            alt="<?= htmlspecialchars((string) ($it['location_title'] ?: 'Itinerary stop'), ENT_QUOTES, 'UTF-8') ?>"
                                                            onerror="this.onerror=null;this.src='../assets/images/travel-logo-blue.png';"
                                                        >
                                                    </div>
                                                    <?php if ($isEditable): ?>
                                                        <input type="file" name="itinerary_images[<?= $idx ?>]" class="hidden-file-input itin-file-input" accept="image/png,image/jpeg,image/webp">
                                                        <button type="button" class="btn-change-img btn-change-itin-img">Change Image</button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- INCLUSIONS AND EXCLUSIONS -->
                    <section class="pkg-section-box">
                        <div class="pkg-section-header">
                            <h2 class="pkg-section-title">Inclusions and Exclusions</h2>
                        </div>
                        <div class="pkg-grid-2">
                            <table class="avail-table">
                                <thead>
                                    <tr>
                                        <th>Inclusions</th>
                                        <th style="width:52px;text-align:right;">
                                            <?php if ($isEditable): ?>
                                                <button type="button" class="btn-add-row" data-add-list="inclusion">+</button>
                                            <?php endif; ?>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="inclusionsBody" data-next-index="<?= count($incRows) ?>">
                                    <?php if (empty($incRows) && !$isEditable): ?>
                                        <tr><td colspan="2">—</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($incRows as $idx => $item): ?>
                                            <?php if (!$isEditable): ?>
                                                <tr><td colspan="2"><?= htmlspecialchars((string) $item['description'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                                            <?php else: ?>
                                                <tr>
                                                    <td>
                                                        <input type="hidden" name="inclusions[<?= $idx ?>][inclusion_id]" value="<?= (int) $item['inclusion_id'] ?>">
                                                        <input type="text" class="cell-input" name="inclusions[<?= $idx ?>][description]" maxlength="50" value="<?= htmlspecialchars((string) $item['description'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Add inclusion (max 50 chars)">
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <button type="button" class="btn-del-row btn-del-list-row" title="Remove">&#128465;</button>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>

                            <table class="avail-table">
                                <thead>
                                    <tr>
                                        <th>Exclusions</th>
                                        <th style="width:52px;text-align:right;">
                                            <?php if ($isEditable): ?>
                                                <button type="button" class="btn-add-row" data-add-list="exclusion">+</button>
                                            <?php endif; ?>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="exclusionsBody" data-next-index="<?= count($excRows) ?>">
                                    <?php if (empty($excRows) && !$isEditable): ?>
                                        <tr><td colspan="2">—</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($excRows as $idx => $item): ?>
                                            <?php if (!$isEditable): ?>
                                                <tr><td colspan="2"><?= htmlspecialchars((string) $item['description'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                                            <?php else: ?>
                                                <tr>
                                                    <td>
                                                        <input type="hidden" name="exclusions[<?= $idx ?>][inclusion_id]" value="<?= (int) $item['inclusion_id'] ?>">
                                                        <input type="text" class="cell-input" name="exclusions[<?= $idx ?>][description]" maxlength="50" value="<?= htmlspecialchars((string) $item['description'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Add exclusion (max 50 chars)">
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <button type="button" class="btn-del-row btn-del-list-row" title="Remove">&#128465;</button>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- TRAVEL GUIDE -->
                    <section class="pkg-section-box">
                        <div class="pkg-section-header">
                            <h2 class="pkg-section-title">Travel Guide</h2>
                        </div>
                        <div class="pkg-grid-2">
                            <div>
                                <div class="pkg-field">
                                    <label for="pkgVibe">Vibe and Atmosphere*</label>
                                    <textarea
                                        id="pkgVibe"
                                        name="vibe_description"
                                        placeholder="Describe the vibe and atmosphere of the package destination"
                                        <?= $isEditable ? 'required' : 'readonly' ?>
                                    ><?= htmlspecialchars($pkgData['vibe_description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>
                                <div class="pkg-field">
                                    <label for="pkgWardrobe">Wardrobe and Essential Gear*</label>
                                    <textarea
                                        id="pkgWardrobe"
                                        name="essential_description"
                                        placeholder="Include recommended wardrobe and essential gear for travelers"
                                        <?= $isEditable ? 'required' : 'readonly' ?>
                                    ><?= htmlspecialchars($pkgData['essential_description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>
                            </div>

                            <div>
                                <table class="avail-table">
                                    <thead>
                                        <tr>
                                            <th>Bag Check List</th>
                                            <th style="width:52px;text-align:right;">
                                                <?php if ($isEditable): ?>
                                                    <button type="button" class="btn-add-row" data-add-list="checklist">+</button>
                                                <?php endif; ?>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody id="checklistBody" data-next-index="<?= count($chkRows) ?>">
                                        <?php if (empty($chkRows) && !$isEditable): ?>
                                            <tr><td colspan="2">—</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($chkRows as $idx => $item): ?>
                                                <?php if (!$isEditable): ?>
                                                    <tr><td colspan="2"><?= htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                                                <?php else: ?>
                                                    <tr>
                                                        <td>
                                                            <input type="hidden" name="checklist[<?= $idx ?>][checklist_id]" value="<?= (int) $item['checklist_id'] ?>">
                                                            <input type="text" class="cell-input" name="checklist[<?= $idx ?>][item_name]" maxlength="100" value="<?= htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Add item">
                                                        </td>
                                                        <td style="text-align:right;">
                                                            <button type="button" class="btn-del-row btn-del-list-row" title="Remove">&#128465;</button>
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <div class="pkg-footer-bar" id="pkgFooterBar" style="justify-content: <?= $mode === 'edit' ? 'space-between' : 'flex-end' ?>;">
                        <?php if ($mode === 'add'): ?>
                            <a href="package-management.php" class="btn-pkg-secondary">Cancel</a>
                            <button type="submit" class="btn-pkg-primary" <?= empty($destinations) ? 'disabled' : '' ?>>Add Package</button>
                        <?php elseif ($mode === 'edit'): ?>
                            <button type="submit" form="deletePackageForm" class="btn-pkg-danger" id="deletePackageBtn" data-inquiry-count="<?= $inquiryCount ?>">Delete Package</button>
                            <button type="submit" class="btn-pkg-primary">Save Changes</button>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($mode === 'edit'): ?>
                    <form method="POST" action="" id="deletePackageForm" hidden>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="delete_package">
                        <input type="hidden" name="package_id" value="<?= $package_id ?>">
                    </form>
                <?php endif; ?>

                <?php if ($isEditable): ?>
                    <template id="scheduleRowTpl">
                        <tr data-booked="0">
                            <td>
                                <input type="hidden" name="schedules[__IDX__][schedule_id]" value="0">
                                <input type="date" class="cell-input avail-date" name="schedules[__IDX__][start_date]" value="">
                            </td>
                            <td>
                                <input type="number" class="cell-input avail-slots" name="schedules[__IDX__][max_slots]" min="1" step="1" placeholder="Slots" value="">
                            </td>
                            <td>
                                <span class="avail-rem-display">—</span>
                            </td>
                            <td style="text-align:right;">
                                <button type="button" class="btn-del-row btn-del-schedule" title="Remove schedule">&#128465;</button>
                            </td>
                        </tr>
                    </template>

                    <template id="itineraryCardTpl">
                        <div class="itin-card">
                            <input type="hidden" name="itineraries[__IDX__][itinerary_id]" value="0">
                            <input type="hidden" name="itineraries[__IDX__][existing_image_path]" value="">
                            <div class="itin-card-top">
                                <button type="button" class="btn-del-row btn-del-itinerary" title="Remove itinerary">&#128465;</button>
                            </div>
                            <div class="itin-grid">
                                <div>
                                    <div class="pkg-field">
                                        <label>Itinerary Name*</label>
                                        <input type="text" name="itineraries[__IDX__][location_title]" maxlength="100" placeholder="Name itinerary" value="">
                                    </div>
                                    <div class="pkg-field">
                                        <label>Description*</label>
                                        <textarea name="itineraries[__IDX__][activity_details]" placeholder="Describe itinerary"></textarea>
                                    </div>
                                </div>
                                <div>
                                    <div class="pkg-field">
                                        <label>Itinerary Preview</label>
                                        <div class="itin-preview-box">
                                            <img class="itin-preview-img" src="../assets/images/travel-logo-blue.png" alt="Itinerary preview">
                                        </div>
                                        <input type="file" name="itinerary_images[__IDX__]" class="hidden-file-input itin-file-input" accept="image/png,image/jpeg,image/webp">
                                        <button type="button" class="btn-change-img btn-change-itin-img">Change Image</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template id="inclusionRowTpl">
                        <tr>
                            <td>
                                <input type="hidden" name="inclusions[__IDX__][inclusion_id]" value="0">
                                <input type="text" class="cell-input" name="inclusions[__IDX__][description]" maxlength="50" value="" placeholder="Add inclusion (max 50 chars)">
                            </td>
                            <td style="text-align:right;">
                                <button type="button" class="btn-del-row btn-del-list-row" title="Remove">&#128465;</button>
                            </td>
                        </tr>
                    </template>

                    <template id="exclusionRowTpl">
                        <tr>
                            <td>
                                <input type="hidden" name="exclusions[__IDX__][inclusion_id]" value="0">
                                <input type="text" class="cell-input" name="exclusions[__IDX__][description]" maxlength="50" value="" placeholder="Add exclusion (max 50 chars)">
                            </td>
                            <td style="text-align:right;">
                                <button type="button" class="btn-del-row btn-del-list-row" title="Remove">&#128465;</button>
                            </td>
                        </tr>
                    </template>

                    <template id="checklistRowTpl">
                        <tr>
                            <td>
                                <input type="hidden" name="checklist[__IDX__][checklist_id]" value="0">
                                <input type="text" class="cell-input" name="checklist[__IDX__][item_name]" maxlength="100" value="" placeholder="Add item">
                            </td>
                            <td style="text-align:right;">
                                <button type="button" class="btn-del-row btn-del-list-row" title="Remove">&#128465;</button>
                            </td>
                        </tr>
                    </template>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </main>

    <script>
    const packageForm = document.getElementById('packageForm');
    const statusBtn = document.getElementById('pkgStatusBtn');
    const statusInput = document.getElementById('pkgStatusInput');
    const pkgImageFile = document.getElementById('pkgImageFile');
    const pkgPreviewImg = document.getElementById('pkgPreviewImg');
    const deletePackageForm = document.getElementById('deletePackageForm');

    const previewUrls = new WeakMap();

    function showLocalPreview(imgEl, file) {
        if (!imgEl || !file) return;
        const prev = previewUrls.get(imgEl);
        if (prev) URL.revokeObjectURL(prev);
        const next = URL.createObjectURL(file);
        previewUrls.set(imgEl, next);
        imgEl.src = next;
    }

    function appendFromTemplate(containerId, templateId) {
        const container = document.getElementById(containerId);
        const tpl = document.getElementById(templateId);
        if (!container || !tpl) return;

        const idx = Number(container.dataset.nextIndex || 0);
        container.dataset.nextIndex = String(idx + 1);

        const fragment = tpl.content.cloneNode(true);
        fragment.querySelectorAll('[name], [id], [for]').forEach((el) => {
            ['name', 'id', 'for'].forEach((attr) => {
                const val = el.getAttribute(attr);
                if (val && val.includes('__IDX__')) {
                    el.setAttribute(attr, val.replaceAll('__IDX__', String(idx)));
                }
            });
        });

        container.appendChild(fragment);
    }

    if (statusBtn && statusInput && !statusBtn.disabled) {
        statusBtn.addEventListener('click', () => {
            const nextActive = statusInput.value !== 'active';
            statusInput.value = nextActive ? 'active' : 'archived';
            statusBtn.textContent = nextActive ? 'Active' : 'Archived';
            statusBtn.classList.toggle('is-active', nextActive);
        });
    }

    if (packageForm) {
        packageForm.addEventListener('click', (e) => {
            if (e.target.closest('#btnChangePkgImg') && pkgImageFile) {
                pkgImageFile.click();
                return;
            }

            const changeItinBtn = e.target.closest('.btn-change-itin-img');
            if (changeItinBtn) {
                const fileInput = changeItinBtn.closest('.itin-card')?.querySelector('.itin-file-input');
                if (fileInput) fileInput.click();
                return;
            }

            if (e.target.closest('#btnAddSchedule')) {
                appendFromTemplate('availBody', 'scheduleRowTpl');
                return;
            }

            if (e.target.closest('#btnAddItinerary')) {
                appendFromTemplate('itinerariesList', 'itineraryCardTpl');
                return;
            }

            const addListBtn = e.target.closest('[data-add-list]');
            if (addListBtn) {
                const map = {
                    inclusion: ['inclusionsBody', 'inclusionRowTpl'],
                    exclusion: ['exclusionsBody', 'exclusionRowTpl'],
                    checklist: ['checklistBody', 'checklistRowTpl'],
                };
                const target = map[addListBtn.dataset.addList];
                if (target) appendFromTemplate(target[0], target[1]);
                return;
            }

            const delScheduleBtn = e.target.closest('.btn-del-schedule');
            if (delScheduleBtn && !delScheduleBtn.disabled) {
                delScheduleBtn.closest('tr')?.remove();
                return;
            }

            const delItinBtn = e.target.closest('.btn-del-itinerary');
            if (delItinBtn) {
                delItinBtn.closest('.itin-card')?.remove();
                return;
            }

            const delListBtn = e.target.closest('.btn-del-list-row');
            if (delListBtn) {
                delListBtn.closest('tr')?.remove();
            }
        });

        packageForm.addEventListener('change', (e) => {
            if (e.target === pkgImageFile) {
                const file = pkgImageFile.files?.[0];
                if (file) showLocalPreview(pkgPreviewImg, file);
                return;
            }

            if (e.target.matches('.itin-file-input')) {
                const file = e.target.files?.[0];
                const img = e.target.closest('.itin-card')?.querySelector('.itin-preview-img');
                if (file && img) showLocalPreview(img, file);
            }
        });

        packageForm.addEventListener('input', (e) => {
            if (!e.target.matches('.avail-slots')) return;

            const tr = e.target.closest('tr');
            const remEl = tr?.querySelector('.avail-rem-display');
            if (!remEl) return;

            const booked = Number(tr.dataset.booked || 0);
            const rawVal = e.target.value.trim();

            if (rawVal === '' || Number.isNaN(Number(rawVal))) {
                remEl.textContent = '—';
                remEl.style.color = '';
                return;
            }

            const rem = Number(rawVal) - booked;
            remEl.textContent = String(Math.max(0, rem));
            remEl.style.color = rem < 0 ? '#B91C1C' : '';
        });
    }

    if (deletePackageForm) {
        deletePackageForm.addEventListener('submit', (e) => {
            const btn = document.getElementById('deletePackageBtn');
            const count = Number(btn?.dataset.inquiryCount || 0);
            if (count > 0) {
                e.preventDefault();
                alert(`This package is linked to ${count} existing ${count === 1 ? 'inquiry' : 'inquiries'} and cannot be deleted. Set its status to Archived instead.`);
                return;
            }
            if (!confirm('Permanently delete this package and its schedules, itineraries, inclusions, and checklist?')) {
                e.preventDefault();
            }
        });
    }
    </script>
</body>
</html>