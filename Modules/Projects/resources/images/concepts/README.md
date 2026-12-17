# Project concept images

Seven generated building exteriors replace the demo project covers. These are architectural visualizations. They are not photographs of completed BuildSelf projects.

Created with the built-in image generation tool, then resized to 1200 pixels wide and encoded as WebP at quality 78.

The prompt set requests photorealistic Bangladesh apartment building exteriors, believable structures, natural materials, neutral daylight, full-building three-quarter views and landscape 16:10 composition. No text, logos, watermarks, collages or exaggerated glowing windows.

Individual subjects

- demo-urban-oasis.webp depicts an eight-storey cream and stone Dhaka apartment building.
- demo-shobuj-terraces.webp depicts a four-storey brick and beige low-rise Uttara apartment building.
- demo-lake.webp depicts a five-storey white and grey residential building beside an urban lake.
- demo-green.webp depicts a four-storey white and sage-grey Mirpur apartment building on a tree-lined street.
- demo-garden.webp depicts a four-storey cream and brick Mohammadpur building with a shared garden.
- demo-river.webp depicts a five-storey light sandstone residential building in a riverside neighborhood.
- demo-city.webp depicts a six-storey off-white contemporary Dhaka apartment building.

Run `php deploy/update-project-concepts.php` once after deploying to copy the assets into private project storage and replace only the known demo covers. The script backs up existing cover metadata and retains previous image files and gallery entries. It skips covers already updated and stops if a demo project has a custom cover.

After this command on EC2, give the PHP-FPM group read access to the new private directory using the same deployment permissions as other project files.
