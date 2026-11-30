<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Een passende foto per challenge, van Wikimedia Commons (via een URL, niet meer lokaal).
     * Challenge::imageUrl() vraagt per plek een passend formaat op (330, 500 of 960 pixels breed).
     */
    private const IMAGES = [
        52 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/02/Jinego_Elementary_School_1F_Hallway_1.jpg/960px-Jinego_Elementary_School_1F_Hallway_1.jpg', // Loop twee minuten op de gang
        53 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/13/Woman_walking_up_stairs_in_a_modern_building_with_a_yellow_wall_on_a_sunny_day.jpg/960px-Woman_walking_up_stairs_in_a_modern_building_with_a_yellow_wall_on_a_sunny_day.jpg', // Neem een trap in plaats van de lift
        54 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/9f/Woman_power_walking.jpg/960px-Woman_power_walking.jpg', // Wandel vijf minuten tijdens je pauze
        55 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/81/Dog_Walking_in_Trent_Park_-_geograph.org.uk_-_3752506.jpg/960px-Dog_Walking_in_Trent_Park_-_geograph.org.uk_-_3752506.jpg', // Maak een lunchwandeling van tien minuten
        56 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0d/US_Air_Force_%28USAF%29_Captain_%28CPT%29_Cheryl_Morgan%2C_31st_Fighter_Wing_%28FW%29_Protocol%2C_leads_a_step-aerobics_class_held_to_recognize_Women%27s_History_Month%2C_at_Aviano_Air_Base_%28AB%29%2C_Italy_-_DPLA_-_1737dfe85f58beffde5c5c36877eb0c7.jpeg/960px-thumbnail.jpeg', // Marcheer één minuut op de plaats
        57 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/18/Senior_woman_practicing_self-care_and_stretching_in_home_office_while_working_on_laptop.jpg/960px-Senior_woman_practicing_self-care_and_stretching_in_home_office_while_working_on_laptop.jpg', // Doe twintig schouderrollen
        58 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/1c/Woman_stretching_in_home_kitchen_during_morning_routine_while_wearing_sleepwear.jpg/960px-Woman_stretching_in_home_kitchen_during_morning_routine_while_wearing_sleepwear.jpg', // Rek je nek zachtjes links en rechts
        59 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/05/Woman_stretching_her_neck_in_a_bright_room.jpg/960px-Woman_stretching_her_neck_in_a_bright_room.jpg', // Knijp vijftien keer je schouderbladen samen
        60 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/88/A_lady_stretching_her_arms_wide_while_flaunting_her_Karen_attire_under_the_bamboo_shade.jpg/960px-A_lady_stretching_her_arms_wide_while_flaunting_her_Karen_attire_under_the_bamboo_shade.jpg', // Draai tien keer je armen naar voren
        61 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/20/Woman_with_curly_blonde_hair_sitting_in_an_armchair_with_a_laptop_on_her_lap_and_stretching._%2851524763381%29.jpg/960px-Woman_with_curly_blonde_hair_sitting_in_an_armchair_with_a_laptop_on_her_lap_and_stretching._%2851524763381%29.jpg', // Draai tien keer je armen naar achteren
        62 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/dd/Exercise_to_stretch_UCL.JPG/960px-Exercise_to_stretch_UCL.JPG', // Draai je polsen twintig keer
        63 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/54/Person_stretching_hands_while_sitting_at_a_desk_with_a_laptop_open_in_a_room.jpg/960px-Person_stretching_hands_while_sitting_at_a_desk_with_a_laptop_open_in_a_room.jpg', // Open en sluit je handen dertig keer
        64 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/8f/Woman_exercises_at_home_using_a_fitness_mat_and_weights_in_living_room.jpg/960px-Woman_exercises_at_home_using_a_fitness_mat_and_weights_in_living_room.jpg', // Strek je armen tien keer uit
        65 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/aa/Ardha_Matyendrasana_-_Half_Lord_of_the_Fishes_Pose_-_Bound_Arm_Variation.jpg/960px-Ardha_Matyendrasana_-_Half_Lord_of_the_Fishes_Pose_-_Bound_Arm_Variation.jpg', // Draai je bovenlichaam zittend tien keer
        66 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/91/Vishal_trikonasana.jpg/960px-Vishal_trikonasana.jpg', // Buig zittend tien keer zijwaarts
        67 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/bb/Profile_S%E1%BB%91ng_C%C3%A2n_B%E1%BA%B1ng_%28IMG_4880%29_%2828104749209%29.jpg/960px-Profile_S%E1%BB%91ng_C%C3%A2n_B%E1%BA%B1ng_%28IMG_4880%29_%2828104749209%29.jpg', // Til zittend je knieën twintig keer op
        68 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/18/Woman_practicing_yoga_at_home_using_laptop_while_sitting_on_mat.jpg/960px-Woman_practicing_yoga_at_home_using_laptop_while_sitting_on_mat.jpg', // Hef zittend je hielen twintig keer
        69 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c3/Toe_Walking_in_Autism_1.jpg/960px-Toe_Walking_in_Autism_1.jpg', // Til zittend je tenen twintig keer op
        70 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5a/Woman_sitting_on_a_yoga_mat_and_stretching._Pink_plastic_water_bottle_next_to_her.jpg/960px-Woman_sitting_on_a_yoga_mat_and_stretching._Pink_plastic_water_bottle_next_to_her.jpg', // Draai beide enkels tien keer
        71 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/6/6e/Marine_Corps_officer_candidate_participate_in_physical_training.jpg/960px-Marine_Corps_officer_candidate_participate_in_physical_training.jpg', // Sta tien keer op uit je stoel
        72 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5d/Girl_doing_squats_on_a_stability_ball.jpg/960px-Girl_doing_squats_on_a_stability_ball.jpg', // Doe vijftien halve squats
        73 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/0/0a/Young_gymnasts_on_tiptoes.jpg/960px-Young_gymnasts_on_tiptoes.jpg', // Ga tien keer op je tenen staan
        74 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b8/091025-M-1318S-2256_%284044128915%29.jpg/960px-091025-M-1318S-2256_%284044128915%29.jpg', // Rek je kuiten aan de muur
        75 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/2c/Fit_woman_stretching_her_leg_in_gym.jpg/960px-Fit_woman_stretching_her_leg_in_gym.jpg', // Strek je hamstrings één minuut
        76 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/21/Kapot%C4%81sana-pigeon.jpg/960px-Kapot%C4%81sana-pigeon.jpg', // Rek de voorkant van je bovenbenen
        77 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/26/DSC_7393_Arms_wide_open_to_the_sea_soaking_in_the_calm_of_a_quiet_evening.jpg/960px-DSC_7393_Arms_wide_open_to_the_sea_soaking_in_the_calm_of_a_quiet_evening.jpg', // Open je borstspieren bij een deurpost
        78 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/fe/Girl_doing_push-ups_on_a_rock.jpg/960px-Girl_doing_push-ups_on_a_rock.jpg', // Doe tien push-ups tegen de muur
        79 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/ff/Close_up_of_a_woman_doing_pulling_exercise_in_lunging_position.jpg/960px-Close_up_of_a_woman_doing_pulling_exercise_in_lunging_position.jpg', // Doe tien kleine uitvalpassen
        80 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/db/Aerobics_class.jpg/960px-Aerobics_class.jpg', // Stap twintig keer opzij
        81 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/53/Office%2C_Standing_Desk_%285155525455%29.jpg/960px-Office%2C_Standing_Desk_%285155525455%29.jpg', // Werk twee minuten staand
        82 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f8/Foam_rolling_on_back.jpg/960px-Foam_rolling_on_back.jpg', // Span je bilspieren vijftien keer aan
        83 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/9/97/Abdominal_Exercise_Training.jpg/960px-Abdominal_Exercise_Training.jpg', // Span je buikspieren tien keer kort aan
        84 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/3/39/Woman_sits_at_desk_working_on_laptop_in_home_office.jpg/960px-Woman_sits_at_desk_working_on_laptop_in_home_office.jpg', // Controleer één minuut je zithouding
        85 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/b/b3/Stoneywell_-_looking_out_of_the_window_-_geograph.org.uk_-_6968324.jpg/960px-Stoneywell_-_looking_out_of_the_window_-_geograph.org.uk_-_6968324.jpg', // Kijk dertig seconden in de verte
        86 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/cb/Singapore_Drinking-water-station-in-The-Gardens-01.jpg/960px-Singapore_Drinking-water-station-in-The-Gardens-01.jpg', // Loop naar de waterkraan en terug
        87 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/d/d9/9613Baliuag_Town_Business_Centre_37.jpg/960px-9613Baliuag_Town_Business_Centre_37.jpg', // Doe een lopend overleg van vijf minuten
        88 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/6/63/CleancubicleSouth20050109.jpg/960px-CleancubicleSouth20050109.jpg', // Ruim drie minuten staand je bureau op
        89 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/78/Man_and_woman_walking_on_a_narrow_street%2C_Naples%2C_Italy_%28approx._GPS_location%29_%28PPL3-Altered%29_julesvernex2.jpg/960px-Man_and_woman_walking_on_a_narrow_street%2C_Naples%2C_Italy_%28approx._GPS_location%29_%28PPL3-Altered%29_julesvernex2.jpg', // Loop drie minuten naar buiten
        90 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/1b/Barefoot_on_gravel_on_a_barefoot_path.jpg/960px-Barefoot_on_gravel_on_a_barefoot_path.jpg', // Doe twintig rustige hak-heffingen staand
        91 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/e/e5/Male_barefooter_walking_on_a_forest_path_%2841543%29.jpg/960px-Male_barefooter_walking_on_a_forest_path_%2841543%29.jpg', // Loop één minuut op je tenen en hielen
        92 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/1/1d/US_Air_Force_%28USAF%29_Captain_%28CPT%29_Cheryl_Morgan_%28foreground%29%2C_31st_Fighter_Wing_%28FW%29_Protocol%2C_leads_a_step-aerobics_class_held_to_recognize_Women%27s_History_Month%2C_at_Aviano_Air_Bas_-_DPLA_-_0b79bb7151fc461817f62efb71883c87.jpeg/960px-thumbnail.jpeg', // Doe dertig zijstap-tikken
        93 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f1/Stability_ball_squats_outdoors_2.jpg/960px-Stability_ball_squats_outdoors_2.jpg', // Houd dertig seconden een wall sit vast
        94 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/c/c3/Free_souls.jpg/960px-Free_souls.jpg', // Balanceer twintig seconden per been
        95 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/5/5f/Kapotasana-Yoga-Posture-Pigeon.jpg/960px-Kapotasana-Yoga-Posture-Pigeon.jpg', // Open je heupen tien keer per kant
        96 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/82/Bird_dog_exercise.jpg/960px-Bird_dog_exercise.jpg', // Breng je been tien keer naar achteren
        97 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/f/f7/Side-reclining_leg_lift_pose.jpg/960px-Side-reclining_leg_lift_pose.jpg', // Til je been tien keer zijwaarts
        98 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/74/Woman_riding_Phoenix_bicycle_on_Liyuanli_North_St%2C_South_Side_%2820260330165909%29.jpg/960px-Woman_riding_Phoenix_bicycle_on_Liyuanli_North_St%2C_South_Side_%2820260330165909%29.jpg', // Fiets vijf minuten in je pauze
        99 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/2/2b/Top_view_of_a_woman_stretching_on_a_yoga_mat.jpg/960px-Top_view_of_a_woman_stretching_on_a_yoga_mat.jpg', // Neem een actieve rekpauze van drie minuten
        100 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/7/75/Kettle_bell_squats.jpg/960px-Kettle_bell_squats.jpg', // Doe tien langzame squats
        101 => 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/86/Walking_in_the_forest_-_geograph.org.uk_-_2262011.jpg/960px-Walking_in_the_forest_-_geograph.org.uk_-_2262011.jpg', // Maak een frisse-neus-rondje van twee minuten
    ];

    public function up(): void
    {
        foreach (self::IMAGES as $id => $url) {
            DB::table('challenges')->where('id', $id)->update(['img' => $url]);
        }
    }

    /**
     * De oude lokale foto's (Unsplash) zijn verwijderd; terugdraaien laat de URL's staan.
     */
    public function down(): void
    {
        //
    }
};
