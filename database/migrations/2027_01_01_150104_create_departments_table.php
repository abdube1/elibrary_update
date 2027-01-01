<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('group_name', 100)->default('Other');
            $table->timestamps();
        });

        $catalog = [
            'Computing and technology' => [
                'Computer Science', 'Software Engineering', 'Computer Engineering', 'Information Technology',
                'Information Systems', 'Management Information Systems', 'Data Science', 'Artificial Intelligence',
                'Machine Learning', 'Cybersecurity', 'Information Security', 'Network Engineering', 'Cloud Computing',
                'Human-Computer Interaction', 'Robotics', 'Game Development', 'Bioinformatics', 'Computational Science',
                'Web Development', 'Digital Technology',
            ],
            'Engineering' => [
                'Civil Engineering', 'Structural Engineering', 'Mechanical Engineering', 'Electrical Engineering',
                'Electronic Engineering', 'Chemical Engineering', 'Industrial Engineering', 'Manufacturing Engineering',
                'Materials Engineering', 'Environmental Engineering', 'Biomedical Engineering', 'Agricultural Engineering',
                'Mining Engineering', 'Petroleum Engineering', 'Nuclear Engineering', 'Automotive Engineering',
                'Mechatronics Engineering', 'Telecommunications Engineering', 'Marine Engineering', 'Naval Architecture',
                'Transportation Engineering', 'Geomatics Engineering', 'Construction Engineering', 'Energy Engineering',
                'Renewable Energy Engineering', 'Architectural Engineering', 'Systems Engineering',
            ],
            'Aviation and aerospace' => [
                'Aviation', 'Aeronautical Science', 'Aerospace Engineering', 'Aviation Management',
                'Professional Pilot Studies', 'Aircraft Maintenance', 'Avionics', 'Air Traffic Management',
                'Airport Management', 'Flight Operations', 'Aviation Safety', 'Space Science', 'Astronautical Engineering',
            ],
            'Natural sciences and mathematics' => [
                'Biology', 'Microbiology', 'Genetics', 'Biochemistry', 'Biotechnology', 'Chemistry', 'Physics',
                'Astronomy', 'Geology', 'Earth Science', 'Oceanography', 'Meteorology', 'Environmental Science',
                'Ecology', 'Mathematics', 'Applied Mathematics', 'Statistics', 'Actuarial Science', 'Forensic Science',
                'Materials Science',
            ],
            'Medicine and health' => [
                'Medicine', 'Nursing', 'Dentistry', 'Pharmacy', 'Veterinary Medicine', 'Public Health', 'Midwifery',
                'Physiotherapy', 'Occupational Therapy', 'Speech and Language Therapy', 'Medical Laboratory Science',
                'Radiography', 'Nutrition and Dietetics', 'Health Administration', 'Health Informatics', 'Optometry',
                'Medical Imaging', 'Emergency Medical Care', 'Biomedical Science', 'Anatomy', 'Neuroscience',
                'Psychology', 'Counseling', 'Rehabilitation Science',
            ],
            'Business, economics and finance' => [
                'Business Administration', 'Accounting', 'Finance', 'Economics', 'Marketing', 'Human Resource Management',
                'International Business', 'Entrepreneurship', 'Management', 'Supply Chain Management', 'Logistics',
                'Business Analytics', 'Banking', 'Insurance', 'Real Estate', 'E-commerce', 'Project Management',
                'Public Administration', 'Tourism Management',
            ],
            'Social sciences' => [
                'Sociology', 'Political Science', 'Anthropology', 'Geography', 'International Relations', 'Social Work',
                'Criminology', 'Archaeology', 'Development Studies', 'Urban Studies', 'Public Policy',
                'Peace and Conflict Studies', 'Gender Studies', 'Communication Studies', 'Demography',
                'Library and Information Science',
            ],
            'Humanities, languages and religion' => [
                'English', 'History', 'Philosophy', 'Linguistics', 'Literature', 'Religious Studies', 'Theology',
                'Classics', 'Translation and Interpretation', 'French', 'Spanish', 'Arabic', 'Chinese', 'Japanese',
                'German', 'Russian', 'Indigenous Languages', 'Cultural Studies', 'Ethics', 'Writing and Rhetoric',
            ],
            'Law and public service' => [
                'Law', 'Criminal Justice', 'Legal Studies', 'International Law', 'Public Safety', 'Emergency Management',
                'Fire Science', 'Police Studies', 'Diplomacy', 'Government and Public Policy',
            ],
            'Education' => [
                'Early Childhood Education', 'Primary Education', 'Secondary Education', 'Special Education',
                'Educational Psychology', 'Educational Leadership', 'Curriculum and Instruction', 'Adult Education',
                'Teacher Education', 'Educational Technology',
            ],
            'Arts, design and media' => [
                'Fine Arts', 'Graphic Design', 'Industrial Design', 'Interior Design', 'Fashion Design', 'Architecture',
                'Photography', 'Film Studies', 'Animation', 'Music', 'Theatre', 'Dance', 'Creative Writing',
                'Journalism', 'Media Studies', 'Broadcasting', 'Public Relations', 'Digital Media', 'Game Art',
                'Music Production',
            ],
            'Agriculture, food and environment' => [
                'Agriculture', 'Agronomy', 'Animal Science', 'Animal Husbandry', 'Forestry', 'Fisheries', 'Horticulture',
                'Food Science', 'Food Technology', 'Soil Science', 'Agricultural Economics', 'Landscape Architecture',
                'Wildlife Management', 'Natural Resource Management', 'Sustainable Development',
            ],
            'Hospitality, sport and recreation' => [
                'Hospitality Management', 'Hotel Management', 'Culinary Arts', 'Event Management', 'Sports Science',
                'Sports Management', 'Physical Education', 'Recreation Management', 'Exercise Science', 'Leisure Studies',
            ],
            'Other' => [
                'Freshman', 'Pre-Engineering and Computing', 'KG (Zero Class)', 'Remedial', 'No Education',
                'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6', 'Grade 7', 'Grade 8',
                'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12', 'Other',
            ],
        ];

        $now = now();
        $rows = [];
        foreach ($catalog as $groupName => $names) {
            foreach ($names as $name) {
                $rows[] = [
                    'name' => $name,
                    'group_name' => $groupName,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('departments')->insert($rows);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
