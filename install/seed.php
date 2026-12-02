<?php
/**
 * Sample content: categories, services and portfolio projects that use the
 * bundled images in assets/images/samples. Admins can edit or delete all of it.
 */

function seed_categories(): void
{
    $categories = ['Residential Buildings', 'Commercial Buildings', 'Interior Projects', 'Exterior Designs', 'Renovation Projects'];
    foreach ($categories as $i => $name) {
        db_exec('INSERT IGNORE INTO categories (name, slug, sort_order) VALUES (?, ?, ?)', [$name, slugify($name), $i + 1]);
    }
}

/** [title, icon, image, summary, features] */
function sample_services(): array
{
    return [
        ['Residential Construction', 'home', 'svc-residential', 'Custom homes and villas built to last.', "Custom homes & villas\nApartments & townhouses\nTurnkey delivery"],
        ['Commercial Construction', 'building', 'svc-commercial', 'Offices, shops and commercial buildings.', "Offices & business parks\nRetail & hospitality\nWarehouses"],
        ['House Renovation', 'hammer', 'svc-renovation', 'Renovations and extensions for existing homes.', "Kitchens & bathrooms\nExtensions\nRestoration"],
        ['Interior Design', 'sofa', 'svc-interior', 'Stylish, practical interiors for homes and offices.', "Space planning\nCustom joinery\nLighting & finishes"],
        ['Building Planning', 'clipboard', 'svc-planning', 'Budgets, permits and schedules done right.', "Feasibility studies\nPermits & approvals\nCost planning"],
        ['Civil Engineering', 'bridge', 'svc-civil', 'Foundations, roads and site works.', "Earthworks\nFoundations\nRoads & drainage"],
        ['Architecture Design', 'pen-tool', 'svc-architecture', 'Modern designs that fit your budget.', "Concept design\n3D visuals\nConstruction drawings"],
    ];
}

/** Portfolio projects. images = [file, caption]; before/after optional. */
function sample_projects(): array
{
    return [
        ['title' => 'The Azure Villa', 'cat' => 'residential-buildings', 'type' => 'Luxury Villa', 'location' => 'Lake Travis, Texas', 'status' => 'completed', 'client' => 'Private Client', 'year' => 2025, 'area' => '6,800 sq ft', 'featured' => 1,
         'summary' => 'A modern three-level villa with a pool and lake views.',
         'description' => 'A modern villa with large glass walls, an infinity pool and open living spaces. Completed in 14 months.',
         'images' => [['p-azure-1', 'Pool terrace'], ['p-azure-2', 'Front view'], ['p-azure-3', 'Living room'], ['p-azure-4', 'Bedroom']]],
        ['title' => 'Meridian Business Tower', 'cat' => 'commercial-buildings', 'type' => 'Office Tower', 'location' => 'Downtown Austin, Texas', 'status' => 'ongoing', 'client' => 'Meridian Holdings', 'year' => 2027, 'area' => '32 floors', 'featured' => 1,
         'summary' => 'A 32-storey office tower now under construction.',
         'description' => 'A 32-storey office tower with a glass façade. The structure is complete and façade work is under way.',
         'images' => [['p-meridian-1', 'Tower in progress'], ['p-meridian-2', 'Tower cranes'], ['p-meridian-3', 'Steel frame']]],
        ['title' => 'Northgate Corporate Offices', 'cat' => 'commercial-buildings', 'type' => 'Office Fit-out', 'location' => 'Round Rock, Texas', 'status' => 'completed', 'client' => 'Northgate Technologies', 'year' => 2024, 'area' => '58,000 sq ft', 'featured' => 1,
         'summary' => 'A bright, open office across three floors.',
         'description' => 'Open workspaces, meeting rooms and a café across three floors for a growing tech company.',
         'images' => [['p-northgate-1', 'Reception'], ['p-northgate-2', 'Open office'], ['p-northgate-3', 'Meeting room']]],
        ['title' => 'Cedar Lane Heritage Renovation', 'cat' => 'renovation-projects', 'type' => 'Home Renovation', 'location' => 'Hyde Park, Austin', 'status' => 'completed', 'client' => 'The Morrison Family', 'year' => 2024, 'area' => '3,200 sq ft', 'featured' => 1,
         'summary' => 'A 1920s family home fully restored.',
         'description' => 'We restored the original frame, rebuilt the porch and added new electrics, plumbing and a modern kitchen.',
         'images' => [['p-cedar-after', 'Restored home'], ['p-cedar-1', 'Joinery work'], ['p-cedar-2', 'Renovated study']],
         'before' => [['p-cedar-before', 'Before']], 'after' => [['p-cedar-after', 'After']]],
        ['title' => 'Lumière Penthouse Interior', 'cat' => 'interior-projects', 'type' => 'Penthouse Interior', 'location' => 'Rainey Street, Austin', 'status' => 'completed', 'client' => 'Private Client', 'year' => 2025, 'area' => '4,100 sq ft', 'featured' => 1,
         'summary' => 'A warm, minimal penthouse interior.',
         'description' => 'Walnut joinery, stone finishes and soft lighting for a calm city apartment.',
         'images' => [['p-lumiere-1', 'Living area'], ['p-lumiere-2', 'Bedroom'], ['p-lumiere-3', 'Kitchen']]],
        ['title' => 'Palm Crest Courtyard House', 'cat' => 'exterior-designs', 'type' => 'Courtyard Home', 'location' => 'Westlake Hills, Texas', 'status' => 'completed', 'client' => 'Private Client', 'year' => 2023, 'area' => '5,400 sq ft', 'featured' => 0,
         'summary' => 'A courtyard home built around a pool.',
         'description' => 'A single-storey home around a central pool, with outdoor living areas and landscaped gardens.',
         'images' => [['p-palm-1', 'Pool pavilion'], ['p-palm-2', 'Garden view'], ['p-palm-3', 'Evening lighting']]],
        ['title' => 'Skyline Residences', 'cat' => 'residential-buildings', 'type' => 'Apartments', 'location' => 'East Riverside, Austin', 'status' => 'completed', 'client' => 'Skyline Living LLC', 'year' => 2023, 'area' => '168 units', 'featured' => 0,
         'summary' => 'A 168-unit apartment community.',
         'description' => 'Two apartment buildings with balconies, parking, a gym and a rooftop terrace.',
         'images' => [['p-skyline-1', 'Main view'], ['p-skyline-2', 'Balconies'], ['p-skyline-3', 'Courtyard'], ['p-skyline-4', 'Façade']]],
        ['title' => 'Riverside Logistics Park', 'cat' => 'commercial-buildings', 'type' => 'Industrial & Civil Works', 'location' => 'Pflugerville, Texas', 'status' => 'ongoing', 'client' => 'Riverside Industrial', 'year' => 2026, 'area' => '1.2M sq ft', 'featured' => 0,
         'summary' => 'Earthworks, roads and utilities for a logistics park.',
         'description' => 'Site preparation, access roads and utilities for a four-building logistics campus.',
         'images' => [['p-riverside-1', 'Slab preparation'], ['p-riverside-2', 'Earthworks'], ['p-riverside-3', 'Site road']]],
        ['title' => 'Harbourview Kitchen & Living Remodel', 'cat' => 'renovation-projects', 'type' => 'Interior Renovation', 'location' => 'Lakeway, Texas', 'status' => 'completed', 'client' => 'Private Client', 'year' => 2025, 'area' => '1,450 sq ft', 'featured' => 0,
         'summary' => 'A dated ground floor turned into an open living space.',
         'description' => 'We opened up the ground floor and added a new kitchen, oak floors and larger windows.',
         'images' => [['p-harbour-after', 'Living room'], ['p-harbour-1', 'New kitchen']],
         'before' => [['p-harbour-before', 'Before']], 'after' => [['p-harbour-after', 'After']]],
        ['title' => 'Nightfall Pavilion House', 'cat' => 'exterior-designs', 'type' => 'Contemporary Home', 'location' => 'Barton Creek, Texas', 'status' => 'completed', 'client' => 'Private Client', 'year' => 2024, 'area' => '4,900 sq ft', 'featured' => 0,
         'summary' => 'Two timber pavilions linked by a glass bridge.',
         'description' => 'A timber-clad home designed around a large old oak tree.',
         'images' => [['p-nightfall-1', 'Evening view'], ['p-nightfall-2', 'Garden and pool'], ['p-nightfall-3', 'Entrance']]],
        ['title' => 'Oakridge Family Residence', 'cat' => 'residential-buildings', 'type' => 'Family Home', 'location' => 'Cedar Park, Texas', 'status' => 'completed', 'client' => 'The Patel Family', 'year' => 2024, 'area' => '3,900 sq ft', 'featured' => 0,
         'summary' => 'A modern two-storey family home.',
         'description' => 'A bright family home with timber details, an open plan and solar panels.',
         'images' => [['p-oak-1', 'Front view'], ['p-oak-2', 'Garden view'], ['p-oak-3', 'Family room']]],
        ['title' => 'Timber Loft Conversion', 'cat' => 'interior-projects', 'type' => 'Loft Conversion', 'location' => 'South Congress, Austin', 'status' => 'ongoing', 'client' => 'Private Client', 'year' => 2026, 'area' => '2,300 sq ft', 'featured' => 0,
         'summary' => 'An old workshop becoming a loft home.',
         'description' => 'Converting a former workshop into a loft home, keeping the original timber roof.',
         'images' => [['p-timber-1', 'Living space'], ['p-timber-2', 'Stair and courtyard']]],
        ['title' => 'Greenfield Townhomes', 'cat' => 'residential-buildings', 'type' => 'Townhouses', 'location' => 'Georgetown, Texas', 'status' => 'ongoing', 'client' => 'Greenfield Developments', 'year' => 2026, 'area' => '48 homes', 'featured' => 0,
         'summary' => '48 energy-efficient townhomes.',
         'description' => '48 townhomes with gardens and solar panels. Phase one is complete; phase two is in progress.',
         'images' => [['p-greenfield-1', 'Phase one'], ['p-greenfield-2', 'Phase two'], ['p-greenfield-3', 'Slab works']]],
    ];
}

function seed_sample_content(): void
{
    $sample = fn (string $name) => 'assets/images/samples/' . $name . '.jpg';
    $thumb = fn (string $name) => 'assets/images/samples/' . $name . '-thumb.jpg';

    foreach (sample_services() as $i => [$title, $icon, $img, $summary, $features]) {
        db_exec(
            'INSERT INTO services (title, slug, icon, summary, description, features, image_storage, image_key, image_url, image_thumb, sort_order, is_active)
             VALUES (?, ?, ?, ?, NULL, ?, "static", ?, ?, ?, ?, 1)',
            [$title, unique_slug('services', $title), $icon, $summary, $features, $sample($img), $sample($img), $thumb($img), $i + 1]
        );
    }

    $cat = array_column(db_all('SELECT id, slug FROM categories'), 'id', 'slug');
    foreach (sample_projects() as $order => $p) {
        $order++;
        $id = db_insert(
            'INSERT INTO projects (title, slug, category_id, project_type, location, status, client, year, area, summary, description, is_featured, is_published, sort_order, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)',
            [$p['title'], unique_slug('projects', $p['title']), $cat[$p['cat']] ?? null, $p['type'], $p['location'], $p['status'], $p['client'],
             $p['year'], $p['area'], $p['summary'], $p['description'], $p['featured'], $order, date('Y-m-d H:i:s', time() - $order * 86400)]
        );
        $sort = 0;
        $cover = null;
        foreach (['gallery' => $p['images'], 'before' => $p['before'] ?? [], 'after' => $p['after'] ?? []] as $kind => $images) {
            foreach ($images as [$file, $caption]) {
                $size = @getimagesize(ROOT_PATH . '/' . $sample($file)) ?: [null, null];
                $imageId = db_insert(
                    'INSERT INTO project_images (project_id, kind, storage, file_key, url, thumb_url, caption, width, height, sort_order)
                     VALUES (?, ?, "static", ?, ?, ?, ?, ?, ?, ?)',
                    [$id, $kind, $sample($file), $sample($file), $thumb($file), $caption, $size[0], $size[1], $sort++]
                );
                $cover ??= $imageId;
            }
        }
        db_exec('UPDATE projects SET cover_image_id = ? WHERE id = ?', [$cover, $id]);
    }
}
