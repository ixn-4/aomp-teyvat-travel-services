<?php
declare(strict_types=1);

$defaultReminder = 'Our travel agency provides essential information on what to bring and what to expect throughout your journey. However, we also encourage travelers to prepare for unexpected situations by taking the necessary precautions and prioritizing their safety. At Teyvat Travel Services, your safety and well-being are just as important to us as they are to you!';

return [
    'mondstadt' => [
        'destination_id'   => null,
        'name'             => 'Mondstadt',
        'upper'            => 'MONDSTADT',
        'hero_class'       => 'hero-mondstadt',
        'hero_tagline'     => 'THE CITY OF FREEDOM',
        'hero_description' => 'Where the winds tell stories and the skies are within reach.',
        'default_image'    => 'assets/images/mondstadt-destinations.svg',
        'bg_classes'       => [
            'overview'  => 'section-bg-overview',
            'itinerary' => 'section-bg-itinerary',
            'packages'  => 'section-bg-packages',
            'guide'     => 'section-bg-guide',
        ],
        'guide' => [
            'vibe'      => 'Welcome to Mondstadt, where you will experience breezy days, rolling hills, and a relaxing countryside atmosphere—perfect for leisurely walks and peaceful picnics. Take your time to unwind and admire your surroundings while remaining mindful of your safety. From the gentle breeze to the lush greenery, every little detail can leave a lasting memory and bring comfort and joy to your heart!',
            'wardrobe'  => 'When preparing your wardrobe, we highly recommend packing light layers and a trusty windbreaker to comfortably handle the constant Anemo breezes near Cider Lake and Windrise. You will also want to bring comfortable, flat walking shoes for climbing the endless flights of stairs leading up to the grand Cathedral, along with a picnic blanket, your Wind Glider license, and a reusable water bottle.',
            'checklist' => ['Water bottle', 'Walking shoes', 'Personal medications', 'Picnic blanket', 'Light layers', 'Foods and Beverages', 'Windbreaker', 'Wind Glider license'],
            'reminder'  => $defaultReminder,
        ],
    ],

    'liyue' => [
        'destination_id'   => null,
        'name'             => 'Liyue',
        'upper'            => 'LIYUE',
        'hero_class'       => 'hero-liyue',
        'hero_tagline'     => 'THE HARBOR OF STONE AND COMMERCE',
        'hero_description' => 'Where ancient stone tells stories and commerce flows like the tide.',
        'default_image'    => 'assets/images/liyue-destinations.svg',
        'bg_classes'       => [
            'overview'  => 'section-bg-liyue-overview',
            'itinerary' => 'section-bg-liyue-itinerary',
            'packages'  => 'section-bg-liyue-packages',
            'guide'     => 'section-bg-liyue-guide',
        ],
        'guide' => [
            'vibe'      => 'Liyue blends bustling harbor commerce with quiet wetlands and mineral-rich caverns. Expect lively markets, long views across reed beds, and dramatic cliff scenery.',
            'wardrobe'  => 'Pack light layers, comfortable walking shoes for harbor streets and marsh paths, sun protection, and a light jacket for the cooler air near The Chasm.',
            'checklist' => ['Water bottle', 'Walking shoes', 'Sun protection', 'Light jacket', 'Camera', 'Personal medications', 'Cash for markets', 'Reusable bag'],
            'reminder'  => $defaultReminder,
        ],
    ],

    'inazuma' => [
        'destination_id'   => null,
        'name'             => 'Inazuma',
        'upper'            => 'INAZUMA',
        'hero_class'       => 'hero-inazuma',
        'hero_tagline'     => 'THE REALM OF ETERNAL THUNDER',
        'hero_description' => 'Where thunder echoes across the islands of eternity.',
        'default_image'    => 'assets/images/inazuma-destinations.svg',
        'bg_classes'       => [
            'overview'  => 'section-bg-inazuma-overview',
            'itinerary' => 'section-bg-inazuma-itinerary',
            'packages'  => 'section-bg-inazuma-packages',
            'guide'     => 'section-bg-inazuma-guide',
        ],
        'guide' => [
            'vibe'      => "Inazuma's shrine paths and forest trails are quiet and atmospheric, with a dramatic finish along the coast. Expect sacred sites, shaded woods, and open sea views.",
            'wardrobe'  => 'Pack comfortable walking shoes for shrine steps and forest paths, light layers, sun protection for the beach, and a light rain jacket.',
            'checklist' => ['Water bottle', 'Walking shoes', 'Light layers', 'Sun protection', 'Camera', 'Personal medications', 'Rain jacket', 'Reusable bag'],
            'reminder'  => $defaultReminder,
        ],
    ],

    'sumeru' => [
        'destination_id'   => null,
        'name'             => 'Sumeru',
        'upper'            => 'SUMERU',
        'hero_class'       => 'hero-sumeru',
        'hero_tagline'     => 'THE CITY OF WISDOM & RAINFOREST RETREAT',
        'hero_description' => 'Where knowledge blooms and the rainforest whispers ancient secrets.',
        'default_image'    => 'assets/images/sumeru-destinations.svg',
        'bg_classes'       => [
            'overview'  => 'section-bg-sumeru-overview',
            'itinerary' => 'section-bg-sumeru-itinerary',
            'packages'  => 'section-bg-sumeru-packages',
            'guide'     => 'section-bg-sumeru-guide',
        ],
        'guide' => [
            'vibe'      => 'Sumeru City and Gandharva Ville are lush and lively, while Caravan Ribat marks the transition into drier border country. Expect green terraces, forest paths, and a gateway atmosphere.',
            'wardrobe'  => 'Pack light layers, comfortable walking shoes, sun protection for the border, and a light rain jacket for forest areas.',
            'checklist' => ['Water bottle', 'Walking shoes', 'Light layers', 'Sun protection', 'Camera', 'Personal medications', 'Rain jacket', 'Reusable bag'],
            'reminder'  => $defaultReminder,
        ],
    ],

    'fontaine' => [
        'destination_id'   => null,
        'name'             => 'Fontaine',
        'upper'            => 'FONTAINE',
        'hero_class'       => 'hero-fontaine',
        'hero_tagline'     => 'THE CAPITAL OF JUSTICE, STEAM, AND AQUANICS',
        'hero_description' => 'Where justice flows with the waves and impartiality embraces the sea.',
        'default_image'    => 'assets/images/fontaine-destination.svg',
        'bg_classes'       => [
            'overview'  => 'section-bg-fontaine-overview',
            'itinerary' => 'section-bg-fontaine-itinerary',
            'packages'  => 'section-bg-fontaine-packages',
            'guide'     => 'section-bg-fontaine-guide',
        ],
        'guide' => [
            'vibe'      => 'The elegant nation of Fontaine is a breathtaking hub of high fashion, intense courtroom drama, advanced clockwork technology, and gorgeous underwater wonders.',
            'wardrobe'  => 'This is the one destination where you truly want to dress to impress, so you should pack chic, smart-casual outfits and fashionable walking flats for strolling around the Court of Fontaine. Your packing list must also include a high-quality swimsuit for diving excursions, a waterproof camera casing for capturing underwater flora, and a stylish mechanical umbrella for the frequent rains.',
            'checklist' => ['Smart-casual clothes', 'Sunscreen', 'Fashionable walking flats', 'Camera', 'Swimsuit', 'Umbrella'],
            'reminder'  => $defaultReminder,
        ],
    ],

    'natlan' => [
        'destination_id'   => null,
        'name'             => 'Natlan',
        'upper'            => 'NATLAN',
        'hero_class'       => 'hero-natlan',
        'hero_tagline'     => 'THE LAND OF ASH, HOT SPRINGS, AND VALOR',
        'hero_description' => 'Where warriors rise and the land burns with ancient fire.',
        'default_image'    => 'assets/images/natlan-destinations.svg',
        'bg_classes'       => [
            'overview'  => 'section-bg-natlan-overview',
            'itinerary' => 'section-bg-natlan-itinerary',
            'packages'  => 'section-bg-natlan-packages',
            'guide'     => 'section-bg-natlan-guide',
        ],
        'guide' => [
            'vibe'      => "Natlan's arenas, canyons, and hot springs create a high-energy route with moments of relaxation. Expect heat, dramatic rock formations, and lively stadium atmosphere.",
            'wardrobe'  => 'Pack breathable layers, sturdy walking shoes for canyon trails, swimwear for the springs, sun protection, and a light jacket for evenings.',
            'checklist' => ['Water bottle', 'Sturdy shoes', 'Swimwear', 'Sun protection', 'Light jacket', 'Camera', 'Personal medications', 'Reusable bag'],
            'reminder'  => $defaultReminder,
        ],
    ],

    'snezhnaya' => [
        'destination_id'   => null,
        'name'             => 'Snezhnaya',
        'upper'            => 'SNEZHNAYA',
        'hero_class'       => 'hero-snezhnaya',
        'hero_tagline'     => 'THE ETERNAL WHITE TUNDRA',
        'hero_description' => "Where snow blankets the earth and the Tsaritsa's throne stands eternal.",
        'default_image'    => 'assets/images/snezhnaya-destination.svg',
        'bg_classes'       => [
            'overview'  => 'section-bg-snezhnaya-overview',
            'itinerary' => 'section-bg-snezhnaya-itinerary',
            'packages'  => 'section-bg-snezhnaya-packages',
            'guide'     => 'section-bg-snezhnaya-guide',
        ],
        'guide' => [
            'vibe'      => "A cold, formal route through Snezhnaya's imperial outskirts and frozen valleys. Expect snow, wind, and solemn architecture.",
            'wardrobe'  => 'Pack thermal layers, an insulated coat, gloves, sturdy snow boots, and windproof outerwear. Hand warmers and a scarf are strongly recommended.',
            'checklist' => ['Thermal layers', 'Insulated coat', 'Gloves', 'Snow boots', 'Hand warmers', 'Scarf', 'Water bottle', 'Personal medications'],
            'reminder'  => $defaultReminder,
        ],
    ],
];