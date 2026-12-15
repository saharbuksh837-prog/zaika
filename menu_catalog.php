<?php
/**
 * ZAIKA Restaurant - Authoritative Backend Food Menu Catalog
 * Categories: Pizza, Burgers, Fast Food, BBQ, Chinese, Pakistani Food, Drinks, Desserts
 */

declare(strict_types=1);

function getFoodMenuCatalog(): array
{
    return [
        // PIZZA
        [
            'id' => 1,
            'category' => 'Pizza',
            'name' => 'Chicken Tikka Pizza (Large)',
            'description' => 'Stone-baked crust topped with smoky Karachi chicken tikka, red onions, olives, and rich mozzarella cheese.',
            'price' => 1450,
            'image' => 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=600&q=80',
        ],
        [
            'id' => 2,
            'category' => 'Pizza',
            'name' => 'Creamy Malai Fajita Pizza',
            'description' => 'Loaded with marinated fajita chicken, bell peppers, sweet corn, and Zaika creamy garlic sauce.',
            'price' => 1550,
            'image' => 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=600&q=80',
        ],

        // BURGERS
        [
            'id' => 3,
            'category' => 'Burgers',
            'name' => 'Zinger Crunch Burger',
            'description' => 'Golden crispy spiced chicken fillet layered with crisp lettuce, cheddar cheese, and tangy mayo.',
            'price' => 520,
            'image' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=600&q=80',
        ],
        [
            'id' => 4,
            'category' => 'Burgers',
            'name' => 'Smoky Double Beef Burger',
            'description' => 'Double flame-grilled beef patties with melted cheddar, caramelized onions, and smoky BBQ glaze.',
            'price' => 780,
            'image' => 'https://images.unsplash.com/photo-1550547660-d9450f859349?auto=format&fit=crop&w=600&q=80',
        ],

        // FAST FOOD
        [
            'id' => 5,
            'category' => 'Fast Food',
            'name' => 'Loaded Masala Cheese Fries',
            'description' => 'Crispy golden fries smothered in melted cheddar sauce, jalapenos, and signature garlic dip.',
            'price' => 420,
            'image' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?auto=format&fit=crop&w=600&q=80',
        ],
        [
            'id' => 6,
            'category' => 'Fast Food',
            'name' => 'Crispy BBQ Chicken Wings (8 Pcs)',
            'description' => 'Crunchy double-dipped wings tossed in tangy smoky barbecue glaze with ranch dip.',
            'price' => 650,
            'image' => 'https://images.unsplash.com/photo-1567620832903-9fc6debc209f?auto=format&fit=crop&w=600&q=80',
        ],
        [
            'id' => 7,
            'category' => 'Fast Food',
            'name' => 'Grilled Chicken Club Sandwich',
            'description' => 'Triple-decker toasted club sandwich packed with grilled chicken, fried egg, cheese, and fries.',
            'price' => 580,
            'image' => 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?auto=format&fit=crop&w=600&q=80',
        ],

        // BBQ
        [
            'id' => 8,
            'category' => 'BBQ',
            'name' => 'Chicken Malai Boti',
            'description' => 'Tender boneless chicken cubes marinated in cream, green chilli, and mild spices grilled on charcoal.',
            'price' => 800,
            'image' => 'images/bbq.jfif',
        ],
        [
            'id' => 9,
            'category' => 'BBQ',
            'name' => 'Beef Seekh Kabab Plate',
            'description' => 'Four juicy hand-minced beef seekh kababs roasted over live coals with fresh mint raita.',
            'price' => 620,
            'image' => 'images/kabab.jfif',
        ],
        [
            'id' => 10,
            'category' => 'BBQ',
            'name' => 'Royal BBQ Family Platter',
            'description' => 'Assorted seekh kabab, malai boti, chicken tikka, chutney, and freshly baked garlic naans.',
            'price' => 2400,
            'image' => 'images/platter bbq.jfif',
        ],
        [
            'id' => 11,
            'category' => 'BBQ',
            'name' => 'Charcoal Chicken Tikka',
            'description' => 'Classic Karachi-style smoky chicken tikka quarter brushed with butter and lemon.',
            'price' => 480,
            'image' => 'images/tikka.jfif',
        ],

        // CHINESE
        [
            'id' => 12,
            'category' => 'Chinese',
            'name' => 'Chicken Manchurian with Egg Fried Rice',
            'description' => 'Tender chicken bites simmered in sweet & spicy Manchurian sauce served with wok-tossed egg fried rice.',
            'price' => 950,
            'image' => 'https://images.unsplash.com/photo-1585032226651-759b368d7246?auto=format&fit=crop&w=600&q=80',
        ],
        [
            'id' => 13,
            'category' => 'Chinese',
            'name' => 'Special Chicken Chow Mein',
            'description' => 'Stir-fried noodles tossed with tender chicken strips, crunchy vegetables, soy, and chili oil.',
            'price' => 850,
            'image' => 'https://images.unsplash.com/photo-1617093727343-374698b1b08d?auto=format&fit=crop&w=600&q=80',
        ],
        [
            'id' => 14,
            'category' => 'Chinese',
            'name' => 'Szechuan Chili Dry Beef',
            'description' => 'Crispy seared beef strips glazed in bold Szechuan pepper sauce with green chilies and steamed rice.',
            'price' => 1150,
            'image' => 'https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=600&q=80',
        ],

        // PAKISTANI FOOD
        [
            'id' => 15,
            'category' => 'Pakistani Food',
            'name' => 'Special ZAIKA Chicken Biryani',
            'description' => 'Aromatic long-grain basmati rice layered with saffron and spiced Karachi-style dum chicken.',
            'price' => 450,
            'image' => 'images/chicken biryani.jpg',
        ],
        [
            'id' => 16,
            'category' => 'Pakistani Food',
            'name' => 'Traditional Mutton Karahi (Full)',
            'description' => 'Fresh tender mutton cooked in a traditional iron karahi with ripe tomatoes, ginger, and green chillies.',
            'price' => 1850,
            'image' => 'images/mutton karahi.jfif',
        ],
        [
            'id' => 17,
            'category' => 'Pakistani Food',
            'name' => 'Chicken White Karahi',
            'description' => 'Silky creamy chicken karahi infused with crushed black pepper, yogurt, and roasted spices.',
            'price' => 1400,
            'image' => 'images/white karahi.jfif',
        ],
        [
            'id' => 18,
            'category' => 'Pakistani Food',
            'name' => 'Karachi Beef Dum Biryani',
            'description' => 'Rich slow-cooked spiced beef layered with fragrant basmati rice and crispy fried onions.',
            'price' => 550,
            'image' => 'images/beef biryani.jfif',
        ],

        // DRINKS
        [
            'id' => 19,
            'category' => 'Drinks',
            'name' => 'Fresh Mango Shake',
            'description' => 'Chilled creamy Pakistani Chaunsa mango milkshake blended fresh to order.',
            'price' => 280,
            'image' => 'images/mango.jfif',
        ],
        [
            'id' => 20,
            'category' => 'Drinks',
            'name' => 'Mint Margarita',
            'description' => 'Refreshing crushed-ice fresh lime and mint cooler with a hint of black salt.',
            'price' => 250,
            'image' => 'images/lime.jfif',
        ],
        [
            'id' => 21,
            'category' => 'Drinks',
            'name' => 'Sweet Desi Lassi',
            'description' => 'Traditional chilled hand-churned yogurt drink topped with thick creamy malai.',
            'price' => 260,
            'image' => 'images/lassi.jfif',
        ],
        [
            'id' => 22,
            'category' => 'Drinks',
            'name' => 'Chilled Soft Drink',
            'description' => 'Ice-cold carbonated cola served with fresh lemon wedges.',
            'price' => 140,
            'image' => 'images/cola.jfif',
        ],

        // DESSERTS
        [
            'id' => 23,
            'category' => 'Desserts',
            'name' => 'Shahi Badami Kheer',
            'description' => 'Slow-simmered cardamom rice pudding topped with roasted pistachios, almonds, and silver leaf.',
            'price' => 350,
            'image' => 'https://images.unsplash.com/photo-1551024506-0bccd828d307?auto=format&fit=crop&w=600&q=80',
        ],
        [
            'id' => 24,
            'category' => 'Desserts',
            'name' => 'Molten Chocolate Lava Cake',
            'description' => 'Warm rich dark chocolate cake with a molten center served alongside vanilla bean ice cream.',
            'price' => 590,
            'image' => 'https://images.unsplash.com/photo-1624353365286-3f8d62daad51?auto=format&fit=crop&w=600&q=80',
        ],
    ];
}

function getFoodMenuById(): array
{
    $map = [];
    foreach (getFoodMenuCatalog() as $item) {
        $map[(int) $item['id']] = $item;
    }
    return $map;
}
