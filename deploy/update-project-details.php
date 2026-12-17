<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$concepts = [
    'demo-urban-oasis' => ['A calmer approach to city living', 'A residential concept with planted balconies, a landscaped arrival and a restrained cream-and-stone exterior.', ['Planted balcony concept', 'Landscaped entrance', 'Natural facade finishes']],
    'demo-shobuj-terraces' => ['A neighborhood made for everyday living', 'A low-rise residential concept with warm brick finishes, recessed balconies and a considered relationship to its neighborhood.', ['Brick and plaster facade', 'Shaded balcony concept', 'Shared rooftop concept']],
    'demo-lake' => ['A fresh outlook on residential living', 'A lakeside-inspired residential concept that explores open views, shaded outdoor spaces and a simple contemporary facade.', ['Lake-facing visual concept', 'Deep balcony concept', 'Simple contemporary exterior']],
    'demo-green' => ['Space to feel at home', 'A residential concept with a quiet white-and-grey facade, planted surroundings and a welcoming street-level entrance.', ['Tree-lined arrival concept', 'Light-toned facade', 'Welcoming entrance concept']],
    'demo-garden' => ['A greener setting for shared living', 'A garden-led residential concept with warm material accents, family-oriented shared spaces and a planted front setback.', ['Front garden concept', 'Warm brick accents', 'Shared outdoor space concept']],
    'demo-river' => ['A home inspired by its surroundings', 'A riverside-inspired residential concept with light sandstone finishes, practical balconies and a planted entrance.', ['Riverside setting concept', 'Sandstone facade accents', 'Planted entrance concept']],
    'demo-city' => ['Contemporary homes for a connected city', 'An urban residential concept with clean architectural lines, shaded balcony openings and a clearly defined arrival.', ['Contemporary facade', 'Shaded balconies', 'Defined arrival concept']],
];
$records = Illuminate\Support\Facades\DB::table('projects')->whereIn('slug', array_keys($concepts))->whereNull('public_details')->get();
if ($records->isEmpty()) { echo "Project details already populated.".PHP_EOL; exit; }
$disk = Illuminate\Support\Facades\Storage::disk('local');
$backup = 'project-image-backups/details-'.date('YmdHis').'-'.bin2hex(random_bytes(3)).'.json';
if (!$disk->put($backup, json_encode($records, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) throw new RuntimeException('Could not back up project content.');
Illuminate\Support\Facades\DB::transaction(function () use ($records, $concepts) {
    foreach ($records as $project) {
        [$headline, $summary, $highlights] = $concepts[$project->slug];
        $location = implode(', ', array_filter([$project->address, $project->district]));
        $details = [
            'headline' => $headline,
            'concept' => true,
            'overview' => [
                $project->name.' is a sample residential development presented in '.($location ?: 'Bangladesh').'. '.$summary,
                'Explore the project specifications and gallery to understand this concept. The unit, floor and land figures shown are taken from the current project inventory. Contact BuildSelf to confirm current availability, approved plans, final specifications and purchase terms before making a decision.',
            ],
            'highlights' => $highlights,
            'considerations' => ['Lift and accessibility arrangements', 'Parking allocation and vehicle access', 'Backup power and water provisions', 'Entry management and fire safety', 'Shared-space maintenance', 'Final material and fixture schedule'],
            'location_note' => 'The location above is the address recorded for this sample project. Exact plot position, access roads and nearby facilities should be confirmed with the BuildSelf team.',
        ];
        Illuminate\Support\Facades\DB::table('projects')->where('id', $project->id)->update(['public_details' => json_encode($details, JSON_THROW_ON_ERROR)]);
    }
});
echo 'Added detailed content to '.$records->count().' sample projects. Backup: '.$backup.PHP_EOL;
