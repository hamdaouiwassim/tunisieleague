<?php

namespace Database\Seeders;

use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\NewsArticle;
use App\Models\SiteSetting;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TunisianLeagueSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::setValue('current_season', '2025-2026');

        User::firstOrCreate(
            ['email' => 'admin@tunisieleague.tn'],
            [
                'name' => 'TunisieLeague Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );

        $clubsData = [
            [
                'slug' => 'esperance-tunis',
                'short_name' => 'EST',
                'name' => ['ar' => 'الترجي الرياضي التونسي', 'en' => 'Espérance de Tunis', 'fr' => 'Espérance Sportive de Tunis'],
                'city' => ['ar' => 'تونس', 'en' => 'Tunis', 'fr' => 'Tunis'],
                'stadium' => ['ar' => 'ملعب حمادي العقربي برادس', 'en' => 'Hammadi Agrebi Stadium, Radès', 'fr' => 'Stade Hammadi-Agrebi de Radès'],
                'primary_color' => '#D91B24',
                'secondary_color' => '#F7C600',
                'founded_year' => 1919,
                'titles_count' => 33,
            ],
            [
                'slug' => 'club-africain',
                'short_name' => 'CA',
                'name' => ['ar' => 'النادي الإفريقي', 'en' => 'Club Africain', 'fr' => 'Club Africain'],
                'city' => ['ar' => 'تونس', 'en' => 'Tunis', 'fr' => 'Tunis'],
                'stadium' => ['ar' => 'ملعب حمادي العقربي برادس', 'en' => 'Hammadi Agrebi Stadium, Radès', 'fr' => 'Stade Hammadi-Agrebi de Radès'],
                'primary_color' => '#C8102E',
                'secondary_color' => '#FFFFFF',
                'founded_year' => 1920,
                'titles_count' => 13,
            ],
            [
                'slug' => 'etoile-du-sahel',
                'short_name' => 'ESS',
                'name' => ['ar' => 'النجم الرياضي الساحلي', 'en' => 'Étoile du Sahel', 'fr' => 'Étoile Sportive du Sahel'],
                'city' => ['ar' => 'سوسة', 'en' => 'Sousse', 'fr' => 'Sousse'],
                'stadium' => ['ar' => 'الملعب الأولمبي بسوسة', 'en' => 'Stade Olympique de Sousse', 'fr' => 'Stade Olympique de Sousse'],
                'primary_color' => '#B80C1F',
                'secondary_color' => '#FFFFFF',
                'founded_year' => 1925,
                'titles_count' => 11,
            ],
            [
                'slug' => 'cs-sfaxien',
                'short_name' => 'CSS',
                'name' => ['ar' => 'النادي الرياضي الصفاقسي', 'en' => 'CS Sfaxien', 'fr' => 'Club Sportif Sfaxien'],
                'city' => ['ar' => 'صفاقس', 'en' => 'Sfax', 'fr' => 'Sfax'],
                'stadium' => ['ar' => 'ملعب الطيب المهيري', 'en' => 'Taieb Mhiri Stadium', 'fr' => 'Stade Taïeb-Mehiri'],
                'primary_color' => '#111827',
                'secondary_color' => '#F9FAFB',
                'founded_year' => 1928,
                'titles_count' => 8,
            ],
            [
                'slug' => 'us-monastir',
                'short_name' => 'USMo',
                'name' => ['ar' => 'الاتحاد الرياضي المنستيري', 'en' => 'US Monastir', 'fr' => 'Union Sportive Monastirienne'],
                'city' => ['ar' => 'المنستير', 'en' => 'Monastir', 'fr' => 'Monastir'],
                'stadium' => ['ar' => 'ملعب مصطفى بن جنات', 'en' => 'Mustapha Ben Jannet Stadium', 'fr' => 'Stade Mustapha-Ben-Jannet'],
                'primary_color' => '#1D4ED8',
                'secondary_color' => '#FFFFFF',
                'founded_year' => 1923,
                'titles_count' => 0,
            ],
            [
                'slug' => 'stade-tunisien',
                'short_name' => 'ST',
                'name' => ['ar' => 'الملعب التونسي', 'en' => 'Stade Tunisien', 'fr' => 'Stade Tunisien'],
                'city' => ['ar' => 'باردو، تونس', 'en' => 'Bardo, Tunis', 'fr' => 'Le Bardo, Tunis'],
                'stadium' => ['ar' => 'ملعب الهادي النيفر', 'en' => 'Hédi Enneifer Stadium', 'fr' => 'Stade Hédi-Enneifer'],
                'primary_color' => '#15803D',
                'secondary_color' => '#DC2626',
                'founded_year' => 1948,
                'titles_count' => 4,
            ],
            [
                'slug' => 'olympique-beja',
                'short_name' => 'OB',
                'name' => ['ar' => 'الأولمبي الباجي', 'en' => 'Olympique de Béja', 'fr' => 'Olympique de Béja'],
                'city' => ['ar' => 'باجة', 'en' => 'Béja', 'fr' => 'Béja'],
                'stadium' => ['ar' => 'ملعب بوجمعة الكميتي', 'en' => 'Boujemaa Kmiti Stadium', 'fr' => 'Stade Boujemaa-Kmiti'],
                'primary_color' => '#DC2626',
                'secondary_color' => '#FFFFFF',
                'founded_year' => 1929,
                'titles_count' => 0,
            ],
            [
                'slug' => 'ca-bizertin',
                'short_name' => 'CAB',
                'name' => ['ar' => 'النادي الرياضي البنزرتي', 'en' => 'CA Bizertin', 'fr' => 'Club Athlétique Bizertin'],
                'city' => ['ar' => 'بنزرت', 'en' => 'Bizerte', 'fr' => 'Bizerte'],
                'stadium' => ['ar' => 'ملعب 15 أكتوبر', 'en' => '15 October Stadium', 'fr' => 'Stade du 15-Octobre'],
                'primary_color' => '#EAB308',
                'secondary_color' => '#111827',
                'founded_year' => 1928,
                'titles_count' => 4,
            ],
            [
                'slug' => 'es-metlaoui',
                'short_name' => 'ESM',
                'name' => ['ar' => 'النجم الرياضي بالمتلوي', 'en' => 'ES Métlaoui', 'fr' => 'Étoile Sportive de Métlaoui'],
                'city' => ['ar' => 'المتلوي', 'en' => 'Métlaoui', 'fr' => 'Métlaoui'],
                'stadium' => ['ar' => 'الملعب البلدي بالمتلوي', 'en' => 'Métlaoui Municipal Stadium', 'fr' => 'Stade Municipal de Métlaoui'],
                'primary_color' => '#CA8A04',
                'secondary_color' => '#1E293B',
                'founded_year' => 1950,
                'titles_count' => 0,
            ],
            [
                'slug' => 'us-ben-guerdane',
                'short_name' => 'USBG',
                'name' => ['ar' => 'الاتحاد الرياضي ببن قردان', 'en' => 'US Ben Guerdane', 'fr' => 'Union Sportive de Ben Guerdane'],
                'city' => ['ar' => 'بن قردان', 'en' => 'Ben Guerdane', 'fr' => 'Ben Guerdane'],
                'stadium' => ['ar' => 'ملعب 7 مارس', 'en' => '7 March Stadium', 'fr' => 'Stade du 7-Mars'],
                'primary_color' => '#FACC15',
                'secondary_color' => '#0F172A',
                'founded_year' => 1936,
                'titles_count' => 0,
            ],
            [
                'slug' => 'as-soliman',
                'short_name' => 'ASS',
                'name' => ['ar' => 'المستقبل الرياضي بسليمان', 'en' => 'AS Soliman', 'fr' => 'Avenir Sportif de Soliman'],
                'city' => ['ar' => 'سليمان', 'en' => 'Soliman', 'fr' => 'Soliman'],
                'stadium' => ['ar' => 'الملعب البلدي بسليمان', 'en' => 'Soliman Municipal Stadium', 'fr' => 'Stade Municipal de Soliman'],
                'primary_color' => '#047857',
                'secondary_color' => '#FFFFFF',
                'founded_year' => 1960,
                'titles_count' => 0,
            ],
            [
                'slug' => 'js-omrane',
                'short_name' => 'JSO',
                'name' => ['ar' => 'الشبيبة الرياضية بالعمران', 'en' => 'JS Omrane', 'fr' => 'Jeunesse Sportive d\'El Omrane'],
                'city' => ['ar' => 'العمران، تونس', 'en' => 'El Omrane, Tunis', 'fr' => 'El Omrane, Tunis'],
                'stadium' => ['ar' => 'ملعب الشاذلي زويتن', 'en' => 'Chedly Zouiten Stadium', 'fr' => 'Stade Chedly-Zouiten'],
                'primary_color' => '#0284C7',
                'secondary_color' => '#FFFFFF',
                'founded_year' => 1943,
                'titles_count' => 0,
            ],
            [
                'slug' => 'egs-gafsa',
                'short_name' => 'EGSG',
                'name' => ['ar' => 'القوافل الرياضية بقفصة', 'en' => 'EGS Gafsa', 'fr' => 'El Gawafel Sportives de Gafsa'],
                'city' => ['ar' => 'قفصة', 'en' => 'Gafsa', 'fr' => 'Gafsa'],
                'stadium' => ['ar' => 'الملعب الأولمبي بقفصة', 'en' => 'Gafsa Olympic Stadium', 'fr' => 'Stade Olympique de Gafsa'],
                'primary_color' => '#16A34A',
                'secondary_color' => '#FACC15',
                'founded_year' => 1967,
                'titles_count' => 0,
            ],
            [
                'slug' => 'as-gabes',
                'short_name' => 'ASG',
                'name' => ['ar' => 'المستقبل الرياضي بقابس', 'en' => 'AS Gabès', 'fr' => 'Avenir Sportif de Gabès'],
                'city' => ['ar' => 'قابس', 'en' => 'Gabès', 'fr' => 'Gabès'],
                'stadium' => ['ar' => 'الملعب الأولمبي بقابس', 'en' => 'Gabès Olympic Stadium', 'fr' => 'Stade Olympique de Gabès'],
                'primary_color' => '#DC2626',
                'secondary_color' => '#111827',
                'founded_year' => 1978,
                'titles_count' => 0,
            ],
        ];

        $clubs = [];
        foreach ($clubsData as $data) {
            $data['logo_path'] = "images/clubs/{$data['slug']}.svg";
            $clubs[$data['short_name']] = Club::create($data);
        }

        // Seed Matches across Rounds 11, 12, 13 (finished), 14 (live + finished), 15 (scheduled)
        $matchesData = [
            // Round 11
            ['round' => 11, 'home' => 'EST', 'away' => 'CSS', 'hs' => 2, 'as' => 0, 'status' => 'finished', 'days' => -21],
            ['round' => 11, 'home' => 'CA', 'away' => 'OB', 'hs' => 3, 'as' => 1, 'status' => 'finished', 'days' => -21],
            ['round' => 11, 'home' => 'ESS', 'away' => 'ST', 'hs' => 1, 'as' => 1, 'status' => 'finished', 'days' => -20],
            ['round' => 11, 'home' => 'USMo', 'away' => 'CAB', 'hs' => 2, 'as' => 1, 'status' => 'finished', 'days' => -20],
            ['round' => 11, 'home' => 'ESM', 'away' => 'ASS', 'hs' => 1, 'as' => 0, 'status' => 'finished', 'days' => -20],
            ['round' => 11, 'home' => 'USBG', 'away' => 'JSO', 'hs' => 0, 'as' => 0, 'status' => 'finished', 'days' => -19],
            ['round' => 11, 'home' => 'EGSG', 'away' => 'ASG', 'hs' => 2, 'as' => 1, 'status' => 'finished', 'days' => -19],

            // Round 12
            ['round' => 12, 'home' => 'CSS', 'away' => 'CA', 'hs' => 1, 'as' => 2, 'status' => 'finished', 'days' => -14],
            ['round' => 12, 'home' => 'ST', 'away' => 'EST', 'hs' => 0, 'as' => 1, 'status' => 'finished', 'days' => -14],
            ['round' => 12, 'home' => 'CAB', 'away' => 'ESS', 'hs' => 0, 'as' => 2, 'status' => 'finished', 'days' => -13],
            ['round' => 12, 'home' => 'OB', 'away' => 'USMo', 'hs' => 1, 'as' => 1, 'status' => 'finished', 'days' => -13],
            ['round' => 12, 'home' => 'ASS', 'away' => 'USBG', 'hs' => 1, 'as' => 0, 'status' => 'finished', 'days' => -13],
            ['round' => 12, 'home' => 'JSO', 'away' => 'EGSG', 'hs' => 2, 'as' => 0, 'status' => 'finished', 'days' => -12],
            ['round' => 12, 'home' => 'ASG', 'away' => 'ESM', 'hs' => 1, 'as' => 1, 'status' => 'finished', 'days' => -12],

            // Round 13
            ['round' => 13, 'home' => 'EST', 'away' => 'CA', 'hs' => 2, 'as' => 2, 'status' => 'finished', 'days' => -7, 'man_of_the_match' => 'يوسف البلايلي', 'man_of_the_match_club' => 'EST', 'scorers' => [
                ['player' => ['ar' => 'يوسف البلايلي', 'en' => 'Youcef Belaïli', 'fr' => 'Youcef Belaïli'], 'minute' => 18, 'team' => 'home'],
                ['player' => ['ar' => 'حمدي العبيدي', 'en' => 'Hamdi Labidi', 'fr' => 'Hamdi Labidi'], 'minute' => 41, 'team' => 'away'],
                ['player' => ['ar' => 'يان ساس', 'en' => 'Yan Sasse', 'fr' => 'Yan Sasse'], 'minute' => 63, 'team' => 'home'],
                ['player' => ['ar' => 'بسام الصرارفي', 'en' => 'Bassem Srarfi', 'fr' => 'Bassem Srarfi'], 'minute' => 84, 'team' => 'away'],
            ], 'stats' => [
                'possession' => ['home' => 56, 'away' => 44],
                'shots' => ['home' => 14, 'away' => 11],
                'shots_on_target' => ['home' => 6, 'away' => 5],
                'corners' => ['home' => 7, 'away' => 4],
                'fouls' => ['home' => 12, 'away' => 15],
                'offsides' => ['home' => 2, 'away' => 3],
                'yellow_cards' => ['home' => 2, 'away' => 3],
                'red_cards' => ['home' => 0, 'away' => 0],
            ]],
            ['round' => 13, 'home' => 'ESS', 'away' => 'USMo', 'hs' => 2, 'as' => 1, 'status' => 'finished', 'days' => -7],
            ['round' => 13, 'home' => 'ST', 'away' => 'CSS', 'hs' => 1, 'as' => 0, 'status' => 'finished', 'days' => -6],
            ['round' => 13, 'home' => 'CAB', 'away' => 'OB', 'hs' => 2, 'as' => 0, 'status' => 'finished', 'days' => -6],
            ['round' => 13, 'home' => 'ESM', 'away' => 'JSO', 'hs' => 0, 'as' => 1, 'status' => 'finished', 'days' => -6],
            ['round' => 13, 'home' => 'USBG', 'away' => 'EGSG', 'hs' => 2, 'as' => 1, 'status' => 'finished', 'days' => -5],
            ['round' => 13, 'home' => 'ASS', 'away' => 'ASG', 'hs' => 1, 'as' => 1, 'status' => 'finished', 'days' => -5],

            // Round 14 (Current Matchday: finished + live)
            ['round' => 14, 'home' => 'CA', 'away' => 'ESS', 'hs' => 2, 'as' => 1, 'status' => 'finished', 'days' => -1],
            ['round' => 14, 'home' => 'USMo', 'away' => 'EST', 'hs' => 1, 'as' => 2, 'status' => 'live', 'minute' => 74, 'days' => 0, 'scorers' => [
                ['player' => ['ar' => 'حازم المستوري', 'en' => 'Hazem Mastouri', 'fr' => 'Hazem Mastouri'], 'minute' => 29, 'team' => 'home'],
                ['player' => ['ar' => 'أشرف الجبري', 'en' => 'Achref Jabri', 'fr' => 'Achref Jabri'], 'minute' => 52, 'team' => 'away'],
                ['player' => ['ar' => 'إلياس موكوانا', 'en' => 'Elias Mokwana', 'fr' => 'Elias Mokwana'], 'minute' => 68, 'team' => 'away'],
            ], 'stats' => [
                'possession' => ['home' => 47, 'away' => 53],
                'shots' => ['home' => 9, 'away' => 12],
                'shots_on_target' => ['home' => 4, 'away' => 5],
                'corners' => ['home' => 3, 'away' => 6],
                'fouls' => ['home' => 11, 'away' => 9],
                'offsides' => ['home' => 1, 'away' => 2],
                'yellow_cards' => ['home' => 2, 'away' => 1],
                'red_cards' => ['home' => 0, 'away' => 0],
            ]],
            ['round' => 14, 'home' => 'CSS', 'away' => 'CAB', 'hs' => 1, 'as' => 0, 'status' => 'live', 'minute' => 61, 'days' => 0],
            ['round' => 14, 'home' => 'OB', 'away' => 'ST', 'hs' => 0, 'as' => 1, 'status' => 'finished', 'days' => -1],
            ['round' => 14, 'home' => 'JSO', 'away' => 'ASS', 'hs' => 2, 'as' => 2, 'status' => 'finished', 'days' => -1],

            // Round 15 (Upcoming)
            ['round' => 15, 'home' => 'EST', 'away' => 'ESS', 'hs' => null, 'as' => null, 'status' => 'scheduled', 'days' => 4],
            ['round' => 15, 'home' => 'ST', 'away' => 'CA', 'hs' => null, 'as' => null, 'status' => 'scheduled', 'days' => 4],
            ['round' => 15, 'home' => 'USMo', 'away' => 'CSS', 'hs' => null, 'as' => null, 'status' => 'scheduled', 'days' => 5],
            ['round' => 15, 'home' => 'CAB', 'away' => 'ESM', 'hs' => null, 'as' => null, 'status' => 'scheduled', 'days' => 5],
            ['round' => 15, 'home' => 'EGSG', 'away' => 'OB', 'hs' => null, 'as' => null, 'status' => 'scheduled', 'days' => 6],
        ];

        foreach ($matchesData as $m) {
            $home = $clubs[$m['home']];
            $away = $clubs[$m['away']];
            $minute = $m['minute'] ?? null;
            $isLive = $m['status'] === 'live';
            $matchPhase = $isLive
                ? (($minute ?? 1) >= 46 ? 'second_half' : 'first_half')
                : ($m['status'] === 'finished' ? 'finished' : null);
            $periodStartedAt = $isLive && $minute
                ? now()->subMinutes($minute >= 46 ? $minute - 46 : $minute - 1)
                : null;

            LeagueMatch::create([
                'season' => '2025-2026',
                'round' => $m['round'],
                'home_club_id' => $home->id,
                'away_club_id' => $away->id,
                'home_score' => $m['hs'],
                'away_score' => $m['as'],
                'status' => $m['status'],
                'match_phase' => $matchPhase,
                'minute' => $minute,
                'scorers_synced' => $m['status'] === 'finished',
                'period_started_at' => $periodStartedAt,
                'venue' => $home->stadium,
                'scorers' => $m['scorers'] ?? null,
                'stats' => $m['stats'] ?? null,
                'man_of_the_match' => $m['man_of_the_match'] ?? null,
                'man_of_the_match_club_id' => isset($m['man_of_the_match_club']) ? $clubs[$m['man_of_the_match_club']]->id : null,
                'kickoff_at' => now()->addDays($m['days'])->setTime(14, 30),
            ]);
        }

        // Seed News Articles
        $newsData = [
            [
                'slug' => 'tunis-derby-ends-in-thrilling-draw-rades',
                'category' => 'match_report',
                'club_id' => $clubs['EST']->id,
                'is_featured' => true,
                'reading_minutes' => 4,
                'author_name' => 'Amine Ben Salem',
                'published_at' => now()->subHours(5),
                'title' => [
                    'ar' => 'ديربي العاصمة ينتهي بتعادل مثير 2-2 بين الترجي والنادي الإفريقي في رادس',
                    'en' => 'Tunis Derby Ends in Thrilling 2-2 Draw Between Espérance and Club Africain at Radès',
                    'fr' => 'Le Derby de Tunis se termine sur un nul spectaculaire (2-2) entre l\'Espérance et le Club Africain',
                ],
                'excerpt' => [
                    'ar' => 'شهد ملعب حمادي العقربي برادس مواجهة حماسية تقاسم فيها الغريمان النقاط بعد أربعة أهداف وأجواء جماهيرية رائعة.',
                    'en' => 'Hammadi Agrebi Stadium witnessed a fiery capital derby as the two Tunis giants shared the spoils in a four-goal thriller.',
                    'fr' => 'Le stade Hammadi-Agrebi de Radès a vibré au rythme d\'un derby intense où les deux rivaux se sont neutralisés après quatre buts.',
                ],
                'body' => [
                    'ar' => "في أجواء جماهيرية استثنائية بملعب حمادي العقربي برادس، حسم التعادل الإيجابي 2-2 قمة الجولة الثالثة عشرة من الرابطة المحترفة الأولى بين الترجي الرياضي التونسي والنادي الإفريقي.\n\nافتتح يوسف البلايلي التسجيل للترجي في الدقيقة 18 بتسديدة قوية من داخل منطقة الجزاء، قبل أن يعادل حمدي العبيدي النتيجة للنادي الإفريقي قبل نهاية الشوط الأول.\n\nفي الشوط الثاني، عاد يان ساس ليمنح التقدم للترجي في الدقيقة 63، لكن بسام الصرارفي خطف هدف التعادل القاتل في الدقيقة 84 ليحافظ الفريقان على صراع الصدارة مشتعلاً.",
                    'en' => "In front of a packed Hammadi Agrebi Stadium in Radès, the Tunis capital derby between Espérance de Tunis and Club Africain ended in an electrifying 2-2 draw.\n\nYoucef Belaïli opened the scoring for Espérance in the 18th minute with a crisp finish, before Hamdi Labidi leveled for Club Africain just before halftime.\n\nYan Sasse restored Espérance's lead shortly after the hour mark, only for Bassem Srarfi to strike back in the 84th minute, keeping the Ligue 1 title race wide open.",
                    'fr' => "Dans un stade Hammadi-Agrebi de Radès en fusion, le derby de la capitale entre l'Espérance de Tunis et le Club Africain s'est soldé par un match nul palpitant (2-2).\n\nYoucef Belaïli a ouvert le score pour les Sang et Or à la 18e minute, avant que Hamdi Labidi n'égalise juste avant la pause.\n\nYan Sasse a redonné l'avantage à l'Espérance à la 63e minute, mais Bassem Srarfi a arraché l'égalisation à la 84e minute, maintenant le suspense en tête de la Ligue Professionnelle 1.",
                ],
            ],
            [
                'slug' => 'club-africain-clinches-vital-win-over-etoile',
                'category' => 'match_report',
                'club_id' => $clubs['CA']->id,
                'is_featured' => false,
                'reading_minutes' => 3,
                'author_name' => 'Yasmine Trabelsi',
                'published_at' => now()->subHours(14),
                'title' => [
                    'ar' => 'النادي الإفريقي يحقق فوزاً ثميناً على النجم الساحلي ويعزز موقعه في الصدارة',
                    'en' => 'Club Africain Secure Crucial 2-1 Victory Over Étoile du Sahel',
                    'fr' => 'Le Club Africain s\'impose face à l\'Étoile du Sahel (2-1) et reste au sommet',
                ],
                'excerpt' => [
                    'ar' => 'حصد النادي الإفريقي ثلاث نقاط غالية أمام النجم الساحلي بفضل أداء منظم في الشوط الثاني.',
                    'en' => 'Club Africain earned three vital points against Étoile du Sahel thanks to a disciplined second-half display.',
                    'fr' => 'Le Club Africain a décroché trois points précieux contre l\'Étoile du Sahel grâce à une seconde période maîtrisée.',
                ],
                'body' => [
                    'ar' => "تمكن النادي الإفريقي من تحقيق انتصار مهم بنتيجة 2-1 على ضيفه النجم الرياضي الساحلي في افتتاح الجولة الرابعة عشرة.\n\nوبهذا الفوز، يواصل النادي الإفريقي الضغط في سباق اللقب وسط إشادة كبيرة بالانضباط التكتيكي للاعبيه.",
                    'en' => "Club Africain claimed a crucial 2-1 win over visiting Étoile du Sahel to kick off Matchday 14.\n\nThe victory keeps Club Africain firmly in the title hunt following a composed tactical performance.",
                    'fr' => "Le Club Africain a remporté une victoire capitale (2-1) face à l'Étoile Sportive du Sahel en ouverture de la 14e journée.\n\nCe succès permet aux Rouge et Blanc de rester pleinement engagés dans la course au titre.",
                ],
            ],
            [
                'slug' => 'stade-tunisien-continues-impressive-run-in-bardo',
                'category' => 'club_news',
                'club_id' => $clubs['ST']->id,
                'is_featured' => false,
                'reading_minutes' => 3,
                'author_name' => 'Karim Gharbi',
                'published_at' => now()->subDay(),
                'title' => [
                    'ar' => 'الملعب التونسي يواصل نتائجه الإيجابية ويحصد فوزاً جديداً خارج الديار',
                    'en' => 'Stade Tunisien Continue Strong Campaign With Away Win in Béja',
                    'fr' => 'Le Stade Tunisien poursuit sa belle série avec un succès à Béja',
                ],
                'excerpt' => [
                    'ar' => 'واصل فريق باردو عروضه القوية هذا الموسم بفوز مستحق على الأولمبي الباجي بهدف دون رد.',
                    'en' => 'The Bardo side extended their impressive run this season with a disciplined 1-0 victory away at Olympique de Béja.',
                    'fr' => 'Le club du Bardo a confirmé sa grande forme en s\'imposant 1-0 sur la pelouse de l\'Olympique de Béja.',
                ],
                'body' => [
                    'ar' => "أكد الملعب التونسي جاهزيته للمنافسة على المراتب الأولى بعد عودته بانتصار ثمين من باجة أمام الأولمبي الباجي بنتيجة 1-0.\n\nوتألق خط دفاع البقلاوة في الحفاظ على نظافة الشباك للمباراة الثالثة توالياً.",
                    'en' => "Stade Tunisien underlined their top-three ambitions with a hard-fought 1-0 away win over Olympique de Béja.\n\nTheir backline recorded a third consecutive clean sheet, earning praise from supporters.",
                    'fr' => "Le Stade Tunisien a confirmé ses ambitions en haut de tableau grâce à une victoire solide (1-0) à Béja.\n\nLa défense stadiste a enregistré un troisième match consécutif sans encaisser de but.",
                ],
            ],
            [
                'slug' => 'tunisian-ligue-1-winter-transfer-window-preview',
                'category' => 'analysis',
                'club_id' => null,
                'is_featured' => false,
                'reading_minutes' => 5,
                'author_name' => 'Mehdi Jaziri',
                'published_at' => now()->subDays(2),
                'title' => [
                    'ar' => 'تحليل: أبرز احتياجات أندية الرابطة المحترفة الأولى في الميركاتو الشتوي',
                    'en' => 'Analysis: What Tunisia\'s Top Ligue 1 Clubs Need in the Winter Transfer Window',
                    'fr' => 'Analyse : Les besoins des cadors de Ligue 1 tunisienne au mercato d\'hiver',
                ],
                'excerpt' => [
                    'ar' => 'نظرة شاملة على المراكز التي تسعى أندية الترجي والإفريقي والنجم والصفاقسي لتعزيزها قبل المرحلة الحاسمة.',
                    'en' => 'A tactical breakdown of the key positions Espérance, Club Africain, Étoile, and CS Sfaxien are targeting.',
                    'fr' => 'Tour d\'horizon des postes clés ciblés par l\'Espérance, le Club Africain, l\'Étoile et le CSS avant le sprint final.',
                ],
                'body' => [
                    'ar' => "مع اقتراب فترة الانتقالات الشتوية، تتجه أنظار جماهير الرابطة المحترفة الأولى نحو صفقات الأندية الكبرى.\n\nيبحث الترجي عن تدعيم الرواق الأيمن، فيما يركز النادي الإفريقي على مهاجم صريح قادر على ترجمة الفرص، بينما يسعى النادي الصفاقسي لاستعادة توازنه في وسط الميدان.",
                    'en' => "As the winter transfer window heats up, Tunisia's leading clubs are evaluating squad depth ahead of the decisive second half of the season.\n\nEspérance are monitoring wingers, Club Africain want a clinical number nine, and CS Sfaxien are prioritizing midfield reinforcement.",
                    'fr' => "À l'approche du mercato hivernal, les grands clubs tunisiens affûtent leurs stratégies pour la phase retour.\n\nL'Espérance cible un ailier percutant, le Club Africain cherche un avant-centre efficace et le CS Sfaxien souhaite renforcer son entrejeu.",
                ],
            ],
            [
                'slug' => 'carthage-eagles-call-up-local-ligue-1-talents',
                'category' => 'national_team',
                'club_id' => null,
                'is_featured' => false,
                'reading_minutes' => 3,
                'author_name' => 'Amine Ben Salem',
                'published_at' => now()->subDays(3),
                'title' => [
                    'ar' => 'نسور قرطاج: بروز لافت للاعبي البطولة التونسية في القائمة الموسعة للمنتخب',
                    'en' => 'Carthage Eagles: Local Ligue 1 Standouts Earn National Team Call-Ups',
                    'fr' => 'Aigles de Carthage : Plusieurs talents de Ligue 1 retenus en sélection nationale',
                ],
                'excerpt' => [
                    'ar' => 'تضمنت القائمة الأولية للمنتخب التونسي عدة أسماء متألقة في الرابطة المحترفة الأولى من المنستير وباردو وسوسة.',
                    'en' => 'Tunisia\'s national team staff rewarded standout domestic performers from Monastir, Bardo, and Sousse.',
                    'fr' => 'Le staff des Aigles de Carthage a récompensé plusieurs joueurs brillants en championnat local.',
                ],
                'body' => [
                    'ar' => "لفتت المستويات القوية في الرابطة المحترفة الأولى أنظار الجهاز الفني للمنتخب التونسي، حيث شملت القائمة الموسعة عدة عناصر من الاتحاد المنستيري والملعب التونسي والنجم الساحلي.",
                    'en' => "Strong domestic form has earned several Tunisian Ligue 1 players a spot in the national team's preliminary squad, including standouts from US Monastir, Stade Tunisien, and Étoile du Sahel.",
                    'fr' => "Les belles performances en Ligue Professionnelle 1 ont convaincu le sélectionneur national d'intégrer plusieurs joueurs issus de l'US Monastir, du Stade Tunisien et de l'Étoile du Sahel.",
                ],
            ],
            [
                'slug' => 'cs-sfaxien-academy-graduates-shine',
                'category' => 'club_news',
                'club_id' => $clubs['CSS']->id,
                'is_featured' => false,
                'reading_minutes' => 3,
                'author_name' => 'Yasmine Trabelsi',
                'published_at' => now()->subDays(4),
                'title' => [
                    'ar' => 'النادي الصفاقسي يراهن على أبناء الأكاديمية في الجولات القادمة',
                    'en' => 'CS Sfaxien Put Faith in Youth Academy Graduates Ahead of Crucial Fixtures',
                    'fr' => 'Le CS Sfaxien mise sur ses jeunes du centre de formation pour les prochains rendez-vous',
                ],
                'excerpt' => [
                    'ar' => 'أثبتت المواهب الشابة في صفاقس حضورها القوي خلال التدريبات والمباريات الأخيرة.',
                    'en' => 'Sfaxien\'s homegrown youngsters have impressed in recent appearances at Taieb Mhiri Stadium.',
                    'fr' => 'Les jeunes pousses sfaxiennes ont convaincu lors des dernières sorties au stade Taïeb-Mehiri.',
                ],
                'body' => [
                    'ar' => "يواصل النادي الرياضي الصفاقسي سياسته في تشبيب الفريق الأول، مع منح دقائق لعب أكبر لمواهب مركز التكوين.",
                    'en' => "CS Sfaxien continue to integrate academy graduates into the senior squad as they push up the Ligue 1 table.",
                    'fr' => "Le Club Sportif Sfaxien poursuit sa politique d'intégration des jeunes talents issus de son académie.",
                ],
            ],
            [
                'slug' => 'caf-champions-league-quarterfinals-draw-preview',
                'category' => 'international',
                'club_id' => null,
                'is_featured' => false,
                'reading_minutes' => 3,
                'author_name' => 'Mehdi Jaziri',
                'published_at' => now()->subHours(8),
                'title' => [
                    'ar' => 'دوري أبطال أفريقيا: مواجهات نارية مرتقبة للأندية العربية في ربع النهائي',
                    'en' => 'CAF Champions League: Fierce Quarterfinal Clashes Await North African Giants',
                    'fr' => 'Ligue des Champions CAF : Des quarts de finale explosifs attendus',
                ],
                'excerpt' => [
                    'ar' => 'تتجه أنظار الجماهير العربية والتونسية نحو قرعة الدور ربع النهائي لدوري أبطال أفريقيا وسط طموحات كبيرة باللقب القاري.',
                    'en' => 'Fans across North Africa turn their attention to the CAF Champions League quarterfinal draw.',
                    'fr' => 'Les regards sont tournés vers le tirage au sort des quarts de finale de la Ligue des Champions CAF.',
                ],
                'body' => [
                    'ar' => "تشهد النسخة الحالية من دوري أبطال أفريقيا منافسة قوية بين كبار القارة السمراء، مع حضور بارز للأندية التونسية والعربية الطامحة لاعتلاء منصة التتويج.",
                    'en' => "This season's CAF Champions League knockout stage promises intense battles among Africa's top clubs.",
                    'fr' => "Cette édition de la Ligue des Champions CAF s'annonce particulièrement disputée à l'approche des quarts de finale.",
                ],
            ],
            [
                'slug' => 'tunisian-internationals-shine-in-european-leagues',
                'category' => 'international',
                'club_id' => null,
                'is_featured' => false,
                'reading_minutes' => 4,
                'author_name' => 'Amine Ben Salem',
                'published_at' => now()->subDays(1),
                'title' => [
                    'ar' => 'المحترفون التونسيون في أوروبا: تألق السخيري والطالبي ومجبري في جولة نهاية الأسبوع',
                    'en' => 'Tunisian Abroad: Skhiri, Talbi, and Mejbri Impress Across European Leagues',
                    'fr' => 'Tunisiens à l\'étranger : Skhiri, Talbi et Mejbri brillent en Europe',
                ],
                'excerpt' => [
                    'ar' => 'واصل المحترفون التونسيون في الدوريات الأوروبية الكبرى تقديم مستويات مميزة عززت جاهزيتهم للاستحقاقات الدولية.',
                    'en' => 'Tunisia\'s European-based stars delivered standout performances over the weekend.',
                    'fr' => 'Les internationaux tunisiens évoluant en Europe se sont illustrés ce week-end.',
                ],
                'body' => [
                    'ar' => "قدم الثلاثي التونسي المحترف في الدوريات الأوروبية أداءً لافتاً خلال مباريات نهاية الأسبوع، حيث نال إلياس السخيري إشادة واسعة في خط الوسط، فيما حافظ منتصر الطالبي على صلابته الدفاعية.",
                    'en' => "Ellyes Skhiri, Montassar Talbi, and Hannibal Mejbri all earned praise for their weekend club displays.",
                    'fr' => "Ellyes Skhiri, Montassar Talbi et Hannibal Mejbri ont tous livré de solides prestations en club.",
                ],
            ],
            [
                'slug' => 'european-champions-league-knockout-round-highlights',
                'category' => 'international',
                'club_id' => null,
                'is_featured' => false,
                'reading_minutes' => 3,
                'author_name' => 'Karim Gharbi',
                'published_at' => now()->subDays(2),
                'title' => [
                    'ar' => 'دوري أبطال أوروبا: قمم كروية مثيرة وأهداف غزيرة في سهرة الأبطال',
                    'en' => 'UEFA Champions League: Dramatic Comebacks and High-Scoring Clashes',
                    'fr' => 'Ligue des Champions UEFA : Des soirées riches en buts et en suspense',
                ],
                'excerpt' => [
                    'ar' => 'شهدت ملاعب القارة الأوروبية مباريات مثيرة في دوري الأبطال أسفرت عن نتائج مفاجئة وصراع محتدم على بطاقات التأهل.',
                    'en' => 'European heavyweights produced thrilling encounters across the Champions League matchday.',
                    'fr' => 'Les géants européens ont offert un spectacle haletant lors de cette journée de Ligue des Champions.',
                ],
                'body' => [
                    'ar' => "حملت سهرة دوري أبطال أوروبا العديد من الإثارة والأهداف الحاسمة في الدقائق الأخيرة، لتبقى حظوظ التأهل مفتوحة قبل مباريات الإياب.",
                    'en' => "Late goals and tactical drama defined another memorable Champions League night.",
                    'fr' => "Des buts dans les derniers instants ont marqué une nouvelle soirée mémorable de Ligue des Champions.",
                ],
            ],
        ];

        foreach ($newsData as $article) {
            NewsArticle::create($article);
        }

        // Seed Transfers
        $transfersData = [
            [
                'player_name' => ['ar' => 'أشرف الجبري', 'en' => 'Achref Jabri', 'fr' => 'Achref Jabri'],
                'position' => 'FW',
                'from_club_id' => $clubs['JSO']->id,
                'to_club_id' => $clubs['EST']->id,
                'transfer_type' => 'permanent',
                'fee_display' => ['ar' => 'صفقة دائمة', 'en' => 'Undisclosed', 'fr' => 'Montant non dévoilé'],
                'status' => 'official',
                'announced_at' => now()->subDays(2),
                'summary' => [
                    'ar' => 'انضم المهاجم المتألق أشرف الجبري إلى الترجي الرياضي بعقد يمتد لثلاثة مواسم ونصف.',
                    'en' => 'In-form forward Achref Jabri joins Espérance de Tunis on a three-and-a-half-year contract.',
                    'fr' => 'L\'attaquant en forme Achref Jabri s\'engage avec l\'Espérance de Tunis pour trois saisons et demie.',
                ],
            ],
            [
                'player_name' => ['ar' => 'محمد أمين بن حميدة', 'en' => 'Mohamed Amine Ben Hamida', 'fr' => 'Mohamed Amine Ben Hamida'],
                'position' => 'DF',
                'from_club_id' => $clubs['EST']->id,
                'to_club_external' => ['ar' => 'نادي خليجي (إشاعة)', 'en' => 'Gulf Pro League Club', 'fr' => 'Club du Golfe'],
                'transfer_type' => 'permanent',
                'fee_display' => ['ar' => '1.2 مليون يورو (محتمل)', 'en' => '€1.2M (Est.)', 'fr' => '1,2 M€ (Est.)'],
                'status' => 'rumor',
                'announced_at' => now()->subDays(1),
                'summary' => [
                    'ar' => 'تقارير تشير إلى اهتمام خارجي بالظهير الأيسر، وإدارة الترجي تتمسك ببقائه حتى نهاية الموسم.',
                    'en' => 'Reports link the left-back with an overseas move, though Espérance want to keep him until summer.',
                    'fr' => 'Des rumeurs évoquent un intérêt étranger pour le latéral gauche, mais l\'Espérance souhaite le retenir.',
                ],
            ],
            [
                'player_name' => ['ar' => 'فراس شواط', 'en' => 'Firas Chaouat', 'fr' => 'Firas Chaouat'],
                'position' => 'FW',
                'from_club_id' => $clubs['ESS']->id,
                'to_club_id' => $clubs['CA']->id,
                'transfer_type' => 'permanent',
                'fee_display' => ['ar' => '450 ألف يورو', 'en' => '€450K', 'fr' => '450 K€'],
                'status' => 'official',
                'announced_at' => now()->subDays(4),
                'summary' => [
                    'ar' => 'النادي الإفريقي يعزز خطه الهجومي بالتعاقد مع الهداف فراس شواط.',
                    'en' => 'Club Africain bolster their attack with the signing of proven striker Firas Chaouat.',
                    'fr' => 'Le Club Africain renforce son attaque en recrutant l\'attaquant Firas Chaouat.',
                ],
            ],
            [
                'player_name' => ['ar' => 'وائل العربي', 'en' => 'Wael Larbi', 'fr' => 'Wael Larbi'],
                'position' => 'MF',
                'from_club_id' => $clubs['OB']->id,
                'to_club_id' => $clubs['ST']->id,
                'transfer_type' => 'loan',
                'fee_display' => ['ar' => 'إعارة لنهاية الموسم', 'en' => 'Season Loan', 'fr' => 'Prêt jusqu\'en juin'],
                'status' => 'official',
                'announced_at' => now()->subDays(5),
                'summary' => [
                    'ar' => 'الملعب التونسي يضم لاعب الوسط وائل العربي على سبيل الإعارة مع خيار الشراء.',
                    'en' => 'Stade Tunisien bring in midfielder Wael Larbi on loan with an option to buy.',
                    'fr' => 'Le Stade Tunisien accueille le milieu Wael Larbi en prêt avec option d\'achat.',
                ],
            ],
            [
                'player_name' => ['ar' => 'علاء غرام', 'en' => 'Alaa Ghram', 'fr' => 'Alaa Ghram'],
                'position' => 'DF',
                'from_club_external' => ['ar' => 'شاختار دونيتسك', 'en' => 'Shakhtar Donetsk', 'fr' => 'Shakhtar Donetsk'],
                'to_club_id' => $clubs['CSS']->id,
                'transfer_type' => 'loan',
                'fee_display' => ['ar' => 'إعارة 6 أشهر (إشاعة)', 'en' => '6-Month Loan (Rumor)', 'fr' => 'Prêt de 6 mois (Rumeur)'],
                'status' => 'rumor',
                'announced_at' => now()->subDays(3),
                'summary' => [
                    'ar' => 'أنباء عن مفاوضات لاستعادة المدافع الدولي على سبيل الإعارة لتعزيز دفاع الصفاقسي.',
                    'en' => 'Talks reportedly underway over a short-term loan return to strengthen CS Sfaxien\'s defense.',
                    'fr' => 'Des discussions seraient en cours pour un prêt de six mois afin de renforcer la défense sfaxienne.',
                ],
            ],
            [
                'player_name' => ['ar' => 'حازم المستوري', 'en' => 'Hazem Mastouri', 'fr' => 'Hazem Mastouri'],
                'position' => 'FW',
                'from_club_id' => $clubs['USMo']->id,
                'to_club_external' => ['ar' => 'الدوري الفرنسي الدرجة الثانية', 'en' => 'Ligue 2 (France)', 'fr' => 'Ligue 2 (France)'],
                'transfer_type' => 'permanent',
                'fee_display' => ['ar' => '600 ألف يورو', 'en' => '€600K (Rumor)', 'fr' => '600 K€ (Rumeur)'],
                'status' => 'rumor',
                'announced_at' => now()->subDays(6),
                'summary' => [
                    'ar' => 'تألق مهاجم الاتحاد المنستيري يجذب أنظار كشافي الأندية الفرنسية.',
                    'en' => 'US Monastir\'s top scorer has attracted scouting interest from French second-tier clubs.',
                    'fr' => 'Les performances de l\'attaquant monastirien attirent les recruteurs de Ligue 2 française.',
                ],
            ],
            [
                'player_name' => ['ar' => 'أيمن الصفاقسي', 'en' => 'Aymen Sfaxi', 'fr' => 'Aymen Sfaxi'],
                'position' => 'FW',
                'from_club_external' => ['ar' => 'لاعب حر', 'en' => 'Free Agent', 'fr' => 'Agent libre'],
                'to_club_id' => $clubs['ESS']->id,
                'transfer_type' => 'free',
                'fee_display' => ['ar' => 'انتقال حر', 'en' => 'Free Transfer', 'fr' => 'Transfert libre'],
                'status' => 'official',
                'announced_at' => now()->subDays(8),
                'summary' => [
                    'ar' => 'النجم الساحلي يتعاقد مع الجناح أيمن الصفاقسي في صفقة انتقال حر لمدة عامين.',
                    'en' => 'Étoile du Sahel sign winger Aymen Sfaxi on a two-year deal as a free agent.',
                    'fr' => 'L\'Étoile du Sahel s\'attache les services de l\'ailier Aymen Sfaxi pour deux ans.',
                ],
            ],
            [
                'player_name' => ['ar' => 'نضال العيفي', 'en' => 'Nidhal Laifi', 'fr' => 'Nidhal Laifi'],
                'position' => 'DF',
                'from_club_id' => $clubs['CAB']->id,
                'to_club_id' => $clubs['USMo']->id,
                'transfer_type' => 'permanent',
                'fee_display' => ['ar' => '180 ألف يورو', 'en' => '€180K', 'fr' => '180 K€'],
                'status' => 'official',
                'announced_at' => now()->subDays(9),
                'summary' => [
                    'ar' => 'الاتحاد المنستيري يدعم خط دفاعه بالتعاقد مع نضال العيفي قادماً من النادي البنزرتي.',
                    'en' => 'US Monastir reinforce their defense by signing Nidhal Laifi from CA Bizertin.',
                    'fr' => 'L\'US Monastir renforce sa défense avec l\'arrivée de Nidhal Laifi en provenance du CAB.',
                ],
            ],
        ];

        foreach ($transfersData as $transfer) {
            Transfer::create($transfer);
        }

        // Seed Club Staff & Squad Members
        $membersData = [
            // EST
            ['club' => 'EST', 'name' => 'ماهر الكنزاري', 'member_type' => 'staff', 'role' => 'مدرب أول', 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'EST', 'name' => 'حمدي المؤدب', 'member_type' => 'staff', 'role' => 'رئيس النادي', 'nationality' => 'تونس', 'sort_order' => 2],
            ['club' => 'EST', 'name' => 'أمان الله مميش', 'member_type' => 'player', 'role' => 'حارس مرمى', 'squad_number' => 1, 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'EST', 'name' => 'ياسين مرياح', 'member_type' => 'player', 'role' => 'مدافع', 'squad_number' => 5, 'nationality' => 'تونس', 'sort_order' => 2],
            ['club' => 'EST', 'name' => 'يان ساس', 'member_type' => 'player', 'role' => 'وسط ميدان', 'squad_number' => 10, 'nationality' => 'البرازيل', 'sort_order' => 3],
            ['club' => 'EST', 'name' => 'يوسف البلايلي', 'member_type' => 'player', 'role' => 'مهاجم', 'squad_number' => 11, 'nationality' => 'الجزائر', 'sort_order' => 4],

            // CA
            ['club' => 'CA', 'name' => 'دافيد بيتوني', 'member_type' => 'staff', 'role' => 'مدرب أول', 'nationality' => 'فرنسا', 'sort_order' => 1],
            ['club' => 'CA', 'name' => 'هيكل دخيل', 'member_type' => 'staff', 'role' => 'رئيس النادي', 'nationality' => 'تونس', 'sort_order' => 2],
            ['club' => 'CA', 'name' => 'معز حسن', 'member_type' => 'player', 'role' => 'حارس مرمى', 'squad_number' => 1, 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'CA', 'name' => 'نادر الغندري', 'member_type' => 'player', 'role' => 'مدافع', 'squad_number' => 4, 'nationality' => 'تونس', 'sort_order' => 2],
            ['club' => 'CA', 'name' => 'بسام الصرارفي', 'member_type' => 'player', 'role' => 'وسط ميدان', 'squad_number' => 7, 'nationality' => 'تونس', 'sort_order' => 3],
            ['club' => 'CA', 'name' => 'حمدي العبيدي', 'member_type' => 'player', 'role' => 'مهاجم', 'squad_number' => 9, 'nationality' => 'تونس', 'sort_order' => 4],

            // ESS
            ['club' => 'ESS', 'name' => 'محمد المكشر', 'member_type' => 'staff', 'role' => 'مدرب أول', 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'ESS', 'name' => 'علي الجمل', 'member_type' => 'player', 'role' => 'حارس مرمى', 'squad_number' => 16, 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'ESS', 'name' => 'أسامة عبيد', 'member_type' => 'player', 'role' => 'وسط ميدان', 'squad_number' => 8, 'nationality' => 'تونس', 'sort_order' => 2],
            ['club' => 'ESS', 'name' => 'راقي العواني', 'member_type' => 'player', 'role' => 'مهاجم', 'squad_number' => 11, 'nationality' => 'تونس', 'sort_order' => 3],

            // CSS
            ['club' => 'CSS', 'name' => 'لسعد الدريدي', 'member_type' => 'staff', 'role' => 'مدرب أول', 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'CSS', 'name' => 'أيمن دحمان', 'member_type' => 'player', 'role' => 'حارس مرمى', 'squad_number' => 1, 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'CSS', 'name' => 'علاء غرام', 'member_type' => 'player', 'role' => 'مدافع', 'squad_number' => 3, 'nationality' => 'تونس', 'sort_order' => 2],
            ['club' => 'CSS', 'name' => 'محمد الضاوي', 'member_type' => 'player', 'role' => 'مهاجم', 'squad_number' => 10, 'nationality' => 'تونس', 'sort_order' => 3],

            // USMo
            ['club' => 'USMo', 'name' => 'فوزي البنزرتي', 'member_type' => 'staff', 'role' => 'مدرب أول', 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'USMo', 'name' => 'بشير بن سعيد', 'member_type' => 'player', 'role' => 'حارس مرمى', 'squad_number' => 1, 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'USMo', 'name' => 'حازم المستوري', 'member_type' => 'player', 'role' => 'مهاجم', 'squad_number' => 9, 'nationality' => 'تونس', 'sort_order' => 2],

            // ST
            ['club' => 'ST', 'name' => 'ماهر القلال', 'member_type' => 'staff', 'role' => 'مدرب أول', 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'ST', 'name' => 'سامي هلال', 'member_type' => 'player', 'role' => 'حارس مرمى', 'squad_number' => 1, 'nationality' => 'تونس', 'sort_order' => 1],
            ['club' => 'ST', 'name' => 'بلال الماجري', 'member_type' => 'player', 'role' => 'مهاجم', 'squad_number' => 10, 'nationality' => 'تونس', 'sort_order' => 2],
        ];

        foreach ($membersData as $member) {
            ClubMember::create([
                'club_id' => $clubs[$member['club']]->id,
                'name' => $member['name'],
                'member_type' => $member['member_type'],
                'role' => $member['role'],
                'squad_number' => $member['squad_number'] ?? null,
                'nationality' => $member['nationality'] ?? null,
                'sort_order' => $member['sort_order'] ?? 0,
            ]);
        }

        // Seed League Top Scorers
        $scorersData = [
            ['club' => 'EST', 'player_name' => 'يوسف البلايلي', 'goals' => 11, 'assists' => 6, 'penalties' => 3, 'matches_played' => 14],
            ['club' => 'USMo', 'player_name' => 'حازم المستوري', 'goals' => 10, 'assists' => 2, 'penalties' => 2, 'matches_played' => 14],
            ['club' => 'CA', 'player_name' => 'حمدي العبيدي', 'goals' => 9, 'assists' => 3, 'penalties' => 1, 'matches_played' => 13],
            ['club' => 'EST', 'player_name' => 'يان ساس', 'goals' => 8, 'assists' => 5, 'penalties' => 0, 'matches_played' => 14],
            ['club' => 'CA', 'player_name' => 'فراس شواط', 'goals' => 7, 'assists' => 2, 'penalties' => 1, 'matches_played' => 12],
            ['club' => 'CA', 'player_name' => 'بسام الصرارفي', 'goals' => 6, 'assists' => 7, 'penalties' => 0, 'matches_played' => 14],
            ['club' => 'ESS', 'player_name' => 'راقي العواني', 'goals' => 6, 'assists' => 4, 'penalties' => 1, 'matches_played' => 13],
            ['club' => 'ST', 'player_name' => 'بلال الماجري', 'goals' => 5, 'assists' => 3, 'penalties' => 0, 'matches_played' => 14],
            ['club' => 'CSS', 'player_name' => 'محمد الضاوي', 'goals' => 5, 'assists' => 2, 'penalties' => 1, 'matches_played' => 12],
            ['club' => 'EST', 'player_name' => 'أشرف الجبري', 'goals' => 4, 'assists' => 2, 'penalties' => 0, 'matches_played' => 11],
        ];

        foreach ($scorersData as $scorer) {
            LeagueScorer::create([
                'season' => '2025-2026',
                'club_id' => $clubs[$scorer['club']]->id,
                'player_name' => $scorer['player_name'],
                'goals' => $scorer['goals'],
                'assists' => $scorer['assists'],
                'penalties' => $scorer['penalties'],
                'matches_played' => $scorer['matches_played'],
            ]);
        }
    }
}
