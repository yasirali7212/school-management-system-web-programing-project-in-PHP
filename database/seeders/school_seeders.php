<?php
/**
 * Repeatable Pakistani School Database Schema Upgrader & Seeder
 * Roots School System - Academic Session 2026-2027
 *
 * Usage:
 *   php database/seeders/school_seeders.php           (Safe repeatable seed - skips if already seeded)
 *   php database/seeders/school_seeders.php --fresh   (Removes old demo data and re-seeds 260 Pakistani students, 16 teachers, 13 classes)
 */

if (php_sapi_name() !== 'cli' && !defined('ALLOW_WEB_SEED')) {
    die('Run this seeder from CLI: php database/seeders/school_seeders.php [--fresh]');
}

require_once __DIR__ . '/../../config/config.php';
$pdo = getDB();

if (!$pdo) {
    fwrite(STDERR, "Database connection failed. Ensure MySQL is running in XAMPP.\n");
    exit(1);
}

$freshMode = in_array('--fresh', $argv ?? [], true);

echo "==========================================================\n";
echo " Pakistani School Management System - Database Seeder\n";
echo "==========================================================\n";

try {
    // ----------------------------------------------------------
    // STEP 1: Safe Schema Upgrade (Preserve tables & add fields)
    // ----------------------------------------------------------
    echo "[1/7] Checking and upgrading schema columns...\n";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `school_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `school_name` VARCHAR(150) NOT NULL DEFAULT 'Roots School System',
            `campus_name` VARCHAR(150) DEFAULT 'Islamabad Main Campus',
            `address` VARCHAR(255) NOT NULL DEFAULT 'Plot 14, Street 8, Sector F-8/3, Islamabad, Pakistan',
            `phone` VARCHAR(40) NOT NULL DEFAULT '051-2854321',
            `email` VARCHAR(100) NOT NULL DEFAULT 'info@roots.edu.pk',
            `principal_name` VARCHAR(100) NOT NULL DEFAULT 'Dr. Tariq Mehmood Qureshi',
            `session_year` VARCHAR(30) NOT NULL DEFAULT '2026-2027',
            `currency` VARCHAR(10) NOT NULL DEFAULT 'PKR',
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $addColIfMissing = function (string $table, string $column, string $definition) use ($pdo) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
        ");
        $stmt->execute([$table, $column]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            echo "      + Added {$table}.{$column}\n";
        }
    };

    $addColIfMissing('students', 'father_name', 'VARCHAR(100) DEFAULT NULL AFTER `parent_id`');
    $addColIfMissing('students', 'guardian_phone', 'VARCHAR(25) DEFAULT NULL AFTER `phone`');
    $addColIfMissing('students', 'email', 'VARCHAR(100) DEFAULT NULL AFTER `guardian_phone`');
    $addColIfMissing('students', 'previous_school', 'VARCHAR(150) DEFAULT NULL AFTER `address`');

    $addColIfMissing('teachers', 'specialization', 'VARCHAR(100) DEFAULT NULL AFTER `qualification`');
    $addColIfMissing('teachers', 'status', "ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER `photo`");

    $addColIfMissing('sections', 'class_teacher_id', 'INT DEFAULT NULL AFTER `capacity`');

    // Add foreign key for sections.class_teacher_id if missing
    $fkCheck = $pdo->query("
        SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = 'sections'
          AND CONSTRAINT_NAME = 'fk_sections_class_teacher'
    ")->fetchColumn();
    if ((int)$fkCheck === 0) {
        $pdo->exec("
            ALTER TABLE `sections`
            ADD CONSTRAINT `fk_sections_class_teacher`
            FOREIGN KEY (`class_teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL
        ");
        echo "      + Added FK sections.class_teacher_id -> teachers.id\n";
    }

    // Seed / update school_settings row
    $settingsCount = (int)$pdo->query("SELECT COUNT(*) FROM `school_settings`")->fetchColumn();
    if ($settingsCount === 0) {
        $pdo->prepare("
            INSERT INTO `school_settings` (school_name, campus_name, address, phone, email, principal_name, session_year, currency)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            'Roots School System',
            'Islamabad Main Campus',
            'Plot 14, Street 8, Sector F-8/3, Islamabad, Pakistan',
            '051-2854321',
            'info@roots.edu.pk',
            'Dr. Tariq Mehmood Qureshi',
            '2026-2027',
            'PKR'
        ]);
    }

    // Check if already seeded with 13 classes & 260 students
    $existingStudents = (int)$pdo->query("SELECT COUNT(*) FROM `students`")->fetchColumn();
    $existingClasses  = (int)$pdo->query("SELECT COUNT(*) FROM `classes`")->fetchColumn();

    if (!$freshMode && $existingClasses === 13 && $existingStudents >= 260) {
        echo "Database already contains {$existingClasses} classes and {$existingStudents} students.\n";
        echo "Skipping seed to prevent duplicates. Run with --fresh to reset and re-seed.\n";
        exit(0);
    }

    // ----------------------------------------------------------
    // STEP 2: Remove Existing Demo Data (Keep Admin Account)
    // ----------------------------------------------------------
    echo "[2/7] Clearing demo/old records while preserving Admin login...\n";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    $tablesToClear = [
        'homework_submissions', 'homework', 'timetables', 'marks',
        'exam_subjects', 'examinations', 'payments', 'fees',
        'fee_structures', 'attendance', 'teacher_assignments',
        'subjects', 'students', 'parents', 'teachers', 'sections',
        'classes', 'announcements'
    ];
    foreach ($tablesToClear as $tbl) {
        $pdo->exec("TRUNCATE TABLE `{$tbl}`");
    }

    // Remove all non-admin users cleanly
    $pdo->exec("DELETE FROM `users` WHERE `role` != 'admin'");
    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM `users` WHERE `username` = 'admin'")->fetchColumn();
    if ($adminCount === 0) {
        $adminHash = password_hash('admin123', PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO `users` (username, email, password, role, status) VALUES (?, ?, ?, 'admin', 'active')")
            ->execute(['admin', 'admin@roots.edu', $adminHash]);
    }
    $adminId = (int)$pdo->query("SELECT id FROM `users` WHERE `role` = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // ----------------------------------------------------------
    // STEP 3: Seed 13 Classes & 26 Sections (Playgroup -> Class 10)
    // ----------------------------------------------------------
    echo "[3/7] Creating 13 classes (Playgroup to Class 10) and 26 sections (A & B)...\n";

    $classDefinitions = [
        ['name' => 'Playgroup', 'level' => 1,  'fee' => 4500, 'prefix' => 'PG'],
        ['name' => 'Nursery',   'level' => 2,  'fee' => 4800, 'prefix' => 'NUR'],
        ['name' => 'Prep',      'level' => 3,  'fee' => 5000, 'prefix' => 'PRP'],
        ['name' => 'Class 1',   'level' => 4,  'fee' => 5500, 'prefix' => 'C01'],
        ['name' => 'Class 2',   'level' => 5,  'fee' => 5800, 'prefix' => 'C02'],
        ['name' => 'Class 3',   'level' => 6,  'fee' => 6000, 'prefix' => 'C03'],
        ['name' => 'Class 4',   'level' => 7,  'fee' => 6400, 'prefix' => 'C04'],
        ['name' => 'Class 5',   'level' => 8,  'fee' => 6800, 'prefix' => 'C05'],
        ['name' => 'Class 6',   'level' => 9,  'fee' => 7200, 'prefix' => 'C06'],
        ['name' => 'Class 7',   'level' => 10, 'fee' => 7600, 'prefix' => 'C07'],
        ['name' => 'Class 8',   'level' => 11, 'fee' => 8000, 'prefix' => 'C08'],
        ['name' => 'Class 9',   'level' => 12, 'fee' => 9000, 'prefix' => 'C09'],
        ['name' => 'Class 10',  'level' => 13, 'fee' => 9500, 'prefix' => 'C10'],
    ];

    $classStmt   = $pdo->prepare("INSERT INTO `classes` (class_name, numeric_level) VALUES (?, ?)");
    $sectionStmt = $pdo->prepare("INSERT INTO `sections` (class_id, section_name, room_no, capacity) VALUES (?, ?, ?, 35)");
    $feeStrStmt  = $pdo->prepare("INSERT INTO `fee_structures` (class_id, fee_title, amount) VALUES (?, 'Monthly Tuition Fee', ?)");

    $classesMap = [];
    foreach ($classDefinitions as $idx => $cDef) {
        $classStmt->execute([$cDef['name'], $cDef['level']]);
        $cId = (int)$pdo->lastInsertId();

        $floorPrefix = $cDef['level'] <= 3 ? 'G-' : ($cDef['level'] <= 8 ? '1' : '2');
        $roomA = 'Room ' . $floorPrefix . str_pad((string)($idx * 2 + 1), 2, '0', STR_PAD_LEFT);
        $roomB = 'Room ' . $floorPrefix . str_pad((string)($idx * 2 + 2), 2, '0', STR_PAD_LEFT);

        $sectionStmt->execute([$cId, 'A', $roomA]);
        $secAId = (int)$pdo->lastInsertId();
        $sectionStmt->execute([$cId, 'B', $roomB]);
        $secBId = (int)$pdo->lastInsertId();

        $feeStrStmt->execute([$cId, $cDef['fee']]);
        $fsId = (int)$pdo->lastInsertId();

        $classesMap[] = [
            'id' => $cId,
            'name' => $cDef['name'],
            'level' => $cDef['level'],
            'prefix' => $cDef['prefix'],
            'fee' => $cDef['fee'],
            'fee_structure_id' => $fsId,
            'sec_a' => $secAId,
            'sec_b' => $secBId,
            'room_a' => $roomA,
            'room_b' => $roomB,
        ];
    }

    // ----------------------------------------------------------
    // STEP 4: Seed 16 Pakistani Teachers
    // ----------------------------------------------------------
    echo "[4/7] Creating 16 Pakistani teachers and assigning class teachers...\n";

    $teacherPassHash = password_hash('teacher123', PASSWORD_BCRYPT);
    $teachersData = [
        ['EMP-2026-001', 'Ayesha',    'Siddiqui',  'Female', '0300-5120101', 'ayesha.siddiqui@roots.edu.pk',  'B.Ed Montessori',          'Early Years & Phonics',    '2020-03-15', 52000, 'House 12, Street 4, Sector G-10/3, Islamabad'],
        ['EMP-2026-002', 'Sadia',     'Farooq',    'Female', '0321-5120102', 'sadia.farooq@roots.edu.pk',     'M.A. English, B.Ed',       'English Language',         '2019-08-01', 64000, 'Flat 7, Al-Noor Apartments, F-11/2, Islamabad'],
        ['EMP-2026-003', 'Muhammad',  'Kamran',    'Male',   '0333-5120103', 'm.kamran@roots.edu.pk',         'M.Sc. Mathematics',        'Mathematics',              '2018-04-10', 78000, 'House 45, Street 11, Chaklala Scheme III, Rawalpindi'],
        ['EMP-2026-004', 'Nadia',     'Parveen',   'Female', '0345-5120104', 'nadia.parveen@roots.edu.pk',    'M.A. Urdu, M.Ed',          'Urdu Literature',          '2021-01-12', 58000, 'House 8, Lane 3, Gulraiz Housing Scheme, Rawalpindi'],
        ['EMP-2026-005', 'Imran',     'Haider',    'Male',   '0301-5120105', 'imran.haider@roots.edu.pk',     'M.Phil Physics',           'Physics',                  '2019-09-05', 88000, 'House 19, Street 22, Sector I-8/4, Islamabad'],
        ['EMP-2026-006', 'Hina',      'Malik',     'Female', '0322-5120106', 'hina.malik@roots.edu.pk',       'M.Sc. Chemistry',          'Chemistry',                '2020-11-18', 82000, 'House 31, Phase 4, Bahria Town, Rawalpindi'],
        ['EMP-2026-007', 'Bilal',     'Qureshi',   'Male',   '0334-5120107', 'bilal.qureshi@roots.edu.pk',    'BS Computer Science',      'Computer Science',         '2021-05-03', 75000, 'Street 6, Sector G-9/1, Islamabad'],
        ['EMP-2026-008', 'Zainab',    'Raza',      'Female', '0302-5120108', 'zainab.raza@roots.edu.pk',      'M.Sc. Biology',            'General Science & Biology','2022-02-14', 72000, 'House 55, Block C, Satellite Town, Rawalpindi'],
        ['EMP-2026-009', 'Waqas',     'Anwar',     'Male',   '0346-5120109', 'waqas.anwar@roots.edu.pk',      'M.A. Islamiat',            'Islamiat & Nazra',         '2020-07-20', 60000, 'House 9, Street 14, Sector G-11/2, Islamabad'],
        ['EMP-2026-010', 'Samina',    'Kausar',    'Female', '0331-5120110', 'samina.kausar@roots.edu.pk',    'M.A. Pakistan Studies',    'Social & Pak Studies',     '2021-09-01', 62000, 'House 27, Street 5, Cavalry Ground, Lahore'],
        ['EMP-2026-011', 'Faisal',    'Nadeem',    'Male',   '0300-5120111', 'faisal.nadeem@roots.edu.pk',    'M.Sc. Mathematics, B.Ed',  'Mathematics',              '2022-08-15', 70000, 'House 104, Sector E-11/3, Islamabad'],
        ['EMP-2026-012', 'Rabia',     'Basit',     'Female', '0323-5120112', 'rabia.basit@roots.edu.pk',      'M.A. English Literature',  'English Language',         '2023-01-09', 61000, 'House 3, Street 18, Sector F-10/2, Islamabad'],
        ['EMP-2026-013', 'Salman',    'Ashraf',    'Male',   '0332-5120113', 'salman.ashraf@roots.edu.pk',    'BS Software Engineering',  'Computer Science',         '2023-04-01', 68000, 'House 62, DHA Phase 2, Islamabad'],
        ['EMP-2026-014', 'Mehwish',   'Javed',     'Female', '0344-5120114', 'mehwish.javed@roots.edu.pk',    'B.Ed Early Childhood',     'Montessori & GK',          '2022-10-10', 49000, 'House 14, Street 7, Peshawar Road, Rawalpindi'],
        ['EMP-2026-015', 'Usman',     'Ghani',     'Male',   '0305-5120115', 'usman.ghani@roots.edu.pk',      'M.A. History, B.Ed',       'History & Geography',      '2021-03-22', 63000, 'House 41, Wah Model Town, Wah Cantt'],
        ['EMP-2026-016', 'bushra',    'Nawaz',     'Female', '0324-5120116', 'bushra.nawaz@roots.edu.pk',     'M.Sc. Environmental Sci.', 'General Science',          '2024-02-01', 56000, 'House 77, Street 2, Sector G-13/1, Islamabad'],
    ];

    $insUserStmt = $pdo->prepare("INSERT INTO `users` (username, email, password, role, status) VALUES (?, ?, ?, ?, 'active')");
    $insTeacherStmt = $pdo->prepare("
        INSERT INTO `teachers` (user_id, employee_id, first_name, last_name, gender, phone, email, qualification, specialization, joining_date, salary, address, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");

    $teacherIds = [];
    $teachersBySpec = [];
    foreach ($teachersData as $td) {
        $td[1] = ucfirst($td[1]); // Ensure capitalized first name
        $insUserStmt->execute([$td[0], $td[5], $teacherPassHash, 'teacher']);
        $uId = (int)$pdo->lastInsertId();
        $insTeacherStmt->execute([$uId, $td[0], $td[1], $td[2], $td[3], $td[4], $td[5], $td[6], $td[7], $td[8], $td[9], $td[10]]);
        $tId = (int)$pdo->lastInsertId();
        $teacherIds[] = $tId;
        $teachersBySpec[$td[7]][] = $tId;
    }

    // Assign a Class Teacher to each of the 26 sections
    $updSecTeacher = $pdo->prepare("UPDATE `sections` SET `class_teacher_id` = ? WHERE `id` = ?");
    $tIdx = 0;
    foreach ($classesMap as $c) {
        $updSecTeacher->execute([$teacherIds[$tIdx % count($teacherIds)], $c['sec_a']]);
        $tIdx++;
        $updSecTeacher->execute([$teacherIds[$tIdx % count($teacherIds)], $c['sec_b']]);
        $tIdx++;
    }

    // ----------------------------------------------------------
    // STEP 5: Seed Subjects & Teacher Assignments for All 13 Classes
    // ----------------------------------------------------------
    echo "[5/7] Creating subjects for all 13 classes and assigning subject teachers...\n";

    $subStmt    = $pdo->prepare("INSERT INTO `subjects` (subject_name, subject_code, class_id) VALUES (?, ?, ?)");
    $assignStmt = $pdo->prepare("INSERT INTO `teacher_assignments` (teacher_id, class_id, section_id, subject_id) VALUES (?, ?, ?, ?)");

    $pickTeacherForSubject = function (string $subName, int $level, int $secOffset) use ($teacherIds): int {
        if (stripos($subName, 'English') !== false) return $level <= 5 ? $teacherIds[1] : $teacherIds[11];
        if (stripos($subName, 'Urdu') !== false) return $teacherIds[3];
        if (stripos($subName, 'Math') !== false) return $level <= 6 ? $teacherIds[10] : $teacherIds[2];
        if (stripos($subName, 'Physics') !== false) return $teacherIds[4];
        if (stripos($subName, 'Chemistry') !== false) return $teacherIds[5];
        if (stripos($subName, 'Computer') !== false) return $level <= 8 ? $teacherIds[12] : $teacherIds[6];
        if (stripos($subName, 'Biology') !== false || stripos($subName, 'Science') !== false) return $secOffset === 0 ? $teacherIds[7] : $teacherIds[15];
        if (stripos($subName, 'Islamiat') !== false || stripos($subName, 'Nazra') !== false) return $teacherIds[8];
        if (stripos($subName, 'Pakistan') !== false || stripos($subName, 'Social') !== false) return $teacherIds[9];
        if (stripos($subName, 'History') !== false) return $teacherIds[14];
        return $level <= 3 ? $teacherIds[0] : $teacherIds[13];
    };

    $subjectsByClass = [];
    foreach ($classesMap as $c) {
        $lvl = $c['level'];
        if ($lvl <= 3) {
            $subList = [
                ['English', 'ENG'], ['Urdu', 'URD'], ['Mathematics', 'MATH'],
                ['General Knowledge', 'GK'], ['Nazra Quran', 'NAZ']
            ];
        } elseif ($lvl <= 8) {
            $subList = [
                ['English', 'ENG'], ['Urdu', 'URD'], ['Mathematics', 'MATH'],
                ['General Science', 'SCI'], ['Islamiat', 'ISL'], ['Social Studies', 'SST'],
                ['Computer Science', 'CS']
            ];
        } else {
            $subList = [
                ['English', 'ENG'], ['Urdu', 'URD'], ['Mathematics', 'MATH'],
                ['Physics', 'PHY'], ['Chemistry', 'CHEM'], ['Computer Science', 'CS'],
                ['Islamiat', 'ISL'], ['Pakistan Studies', 'PST']
            ];
        }

        foreach ($subList as $sDef) {
            $code = $sDef[1] . '-' . $c['prefix'];
            $subStmt->execute([$sDef[0], $code, $c['id']]);
            $subId = (int)$pdo->lastInsertId();
            $subjectsByClass[$c['id']][] = ['id' => $subId, 'name' => $sDef[0], 'code' => $code];

            $tA = $pickTeacherForSubject($sDef[0], $lvl, 0);
            $tB = $pickTeacherForSubject($sDef[0], $lvl, 1);
            $assignStmt->execute([$tA, $c['id'], $c['sec_a'], $subId]);
            $assignStmt->execute([$tB, $c['id'], $c['sec_b'], $subId]);
        }
    }

    // ----------------------------------------------------------
    // STEP 6: Seed 260 Unique Pakistani Students (10 Sec A + 10 Sec B per class)
    // ----------------------------------------------------------
    echo "[6/7] Generating 260 realistic Pakistani students (10 Sec A + 10 Sec B x 13 classes)...\n";

    $studentPassHash = password_hash('student123', PASSWORD_BCRYPT);
    $parentPassHash  = password_hash('parent123', PASSWORD_BCRYPT);

    $maleFirstNames = [
        'Muhammad', 'Ali', 'Usman', 'Hamza', 'Bilal', 'Saad', 'Talha', 'Huzaifa', 'Daniyal', 'Abdullah',
        'Zain', 'Umar', 'Ahmed', 'Hassan', 'Hussain', 'Ibrahim', 'Fahad', 'Arsalan', 'Haris', 'Taha',
        'Awais', 'Subhan', 'Ayan', 'Rayyan', 'Affan', 'Ammar', 'Salman', 'Kashif', 'Junaid', 'Farhan',
        'Shahzaib', 'Muneeb', 'Rohan', 'Saim', 'Haider', 'Yousuf', 'Shayan', 'Sameer', 'Noman', 'Moiz'
    ];
    $femaleFirstNames = [
        'Fatima', 'Ayesha', 'Zainab', 'Hira', 'Maryam', 'Amina', 'Sana', 'Eman', 'Noor', 'Laiba',
        'Mahnoor', 'Areeba', 'Iqra', 'Hafsa', 'Khadija', 'Aliza', 'Nimra', 'Momina', 'Sumaiya', 'Bushra',
        'Maham', 'Anaya', 'Rida', 'Zoya', 'Kinza', 'Urooj', 'Sadia', 'Javeria', 'Mehreen', 'Fiza',
        'Tania', 'Hoorain', 'Nabiha', 'Dua', 'Aiman', 'Sidra', 'Nadia', 'Asma', 'Rabia', 'Saba'
    ];
    $lastNames = [
        'Khan', 'Ahmed', 'Hassan', 'Ali', 'Raza', 'Tariq', 'Mahmood', 'Qureshi', 'Malik', 'Siddiqui',
        'Butt', 'Sheikh', 'Chaudhry', 'Abbasi', 'Awan', 'Raja', 'Gillani', 'Javed', 'Farooq', 'Ansari',
        'Nadeem', 'Hashmi', 'Mirza', 'Cheema', 'Warraich', 'Satti', 'Bhatti', 'Gondal', 'Kiani', 'Janjua',
        'Kazmi', 'Naqvi', 'Bukhari', 'Dar', 'Mughal', 'Bajwa', 'Virk', 'Toor', 'Minhas', 'Afridi'
    ];
    $fatherFirstNames = [
        'Tariq', 'Aslam', 'Pervez', 'Riaz', 'Imran', 'Abdul Rehman', 'Khalid', 'Nasir', 'Zahid', 'Rashid',
        'Sajid', 'Waseem', 'Amjad', 'Nadeem', 'Shafiq', 'Saleem', 'Irfan', 'Kamran', 'Ashfaq', 'Javed',
        'Rizwan', 'Mujahid', 'Fawad', 'Adnan', 'Shoaib', 'Babar', 'Zafar', 'Akram', 'Qasim', 'Sohail'
    ];
    $motherFirstNames = [
        'Rubina', 'Shahnaz', 'Farzana', 'Nasreen', 'Tahira', 'Shamim', 'Samina', 'Kausar', 'Rukhsana', 'Salma',
        'Yasmin', 'Parveen', 'Nighat', 'Uzma', 'Saima', 'Humaira', 'Fozia', 'Naila', 'Asiya', 'Shaista'
    ];
    $occupations = [
        'Civil Engineer', 'Bank Manager', 'Government Officer', 'Business Owner', 'Medical Doctor',
        'Chartered Accountant', 'Army Officer', 'University Lecturer', 'IT Consultant', 'Pharmacist',
        'Architect', 'Telecom Engineer', 'Advocate High Court', 'Textile Exporter', 'School Administrator'
    ];
    $sectors = [
        'Sector F-8/3, Islamabad', 'Sector G-10/2, Islamabad', 'Sector G-11/4, Islamabad', 'Sector I-8/2, Islamabad',
        'Sector E-11/3, Islamabad', 'Bahria Town Phase 4, Islamabad', 'DHA Phase 2, Islamabad',
        'Chaklala Scheme III, Rawalpindi', 'Satellite Town Block B, Rawalpindi', 'Bahria Town Phase 7, Rawalpindi',
        'Gulraiz Housing Scheme, Rawalpindi', 'Askari XIV, Rawalpindi', 'Model Town Block C, Lahore',
        'Gulberg III, Lahore', 'Johar Town Block H, Lahore', 'Wah Model Town, Wah Cantt'
    ];
    $previousSchools = [
        'Beaconhouse School System', 'Allied School System', 'Fauji Foundation Model School',
        'The City School', 'Dar-e-Arqam School', 'Educators School System', 'Fazaia Inter College'
    ];

    $insParentStmt = $pdo->prepare("
        INSERT INTO `parents` (user_id, father_name, mother_name, phone, email, occupation, address)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $insStudentStmt = $pdo->prepare("
        INSERT INTO `students`
        (user_id, admission_no, roll_no, class_id, section_id, parent_id, father_name, first_name, last_name, gender, dob, admission_date, phone, guardian_phone, email, address, previous_school, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");

    $usedFullNames = [];
    $studentCounter = 0;
    $parentCounter = 0;
    $allStudentsList = [];

    // Group pairs of students under shared parents periodically for realistic siblings
    $parentPool = [];

    foreach ($classesMap as $cIndex => $c) {
        $ageYears = 3 + $c['level']; // Playgroup ~4 yrs ... Class 10 ~16 yrs

        foreach (['A' => $c['sec_a'], 'B' => $c['sec_b']] as $secLabel => $secId) {
            for ($roll = 1; $roll <= 10; $roll++) {
                $studentCounter++;
                $admNo = 'ADM-2026-' . str_pad((string)$studentCounter, 3, '0', STR_PAD_LEFT);
                $rollNo = $secLabel . '-' . str_pad((string)$roll, 2, '0', STR_PAD_LEFT);

                // Pick unique gender & name
                $isMale = (($studentCounter + $roll) % 2 === 1);
                $gender = $isMale ? 'Male' : 'Female';
                $firstPool = $isMale ? $maleFirstNames : $femaleFirstNames;

                // Ensure strictly unique full name
                $attempts = 0;
                do {
                    $fIdx = ($studentCounter * 7 + $attempts * 3 + $cIndex) % count($firstPool);
                    $lIdx = ($studentCounter * 11 + $attempts * 5 + $roll) % count($lastNames);
                    $firstName = $firstPool[$fIdx];
                    $lastName  = $lastNames[$lIdx];
                    $fullKey   = $firstName . ' ' . $lastName;
                    $attempts++;
                } while (isset($usedFullNames[$fullKey]) && $attempts < 200);
                $usedFullNames[$fullKey] = true;

                // Parent creation (every 5th student shares an existing parent from a different class to simulate siblings!)
                $address = $sectors[$studentCounter % count($sectors)];
                $houseNo = 'House ' . (10 + ($studentCounter * 3) % 190) . ', Street ' . (1 + $studentCounter % 25) . ', ' . $address;

                if ($studentCounter % 5 === 0 && !empty($parentPool)) {
                    $pickedParent = $parentPool[($studentCounter / 5) % count($parentPool)];
                    $parentId     = $pickedParent['id'];
                    $fatherName   = $pickedParent['father_name'];
                    $guardianPhone = $pickedParent['phone'];
                    $houseNo      = $pickedParent['address'];
                } else {
                    $parentCounter++;
                    $parCode = 'PAR-2026-' . str_pad((string)$parentCounter, 3, '0', STR_PAD_LEFT);
                    $fFirst  = $fatherFirstNames[($parentCounter * 3) % count($fatherFirstNames)];
                    $fatherName = $fFirst . ' ' . $lastName;
                    $motherName = $motherFirstNames[($parentCounter * 5) % count($motherFirstNames)] . ' ' . $lastName;
                    $prefixes = ['0300', '0321', '0333', '0345', '0301', '0312'];
                    $guardianPhone = $prefixes[$parentCounter % count($prefixes)] . '-' . str_pad((string)(5000000 + $parentCounter * 7919 % 4999999), 7, '0', STR_PAD_LEFT);
                    $parentEmail = strtolower(str_replace(' ', '.', $fFirst . '.' . $lastName)) . $parentCounter . '@gmail.com';
                    $occupation  = $occupations[$parentCounter % count($occupations)];

                    $insUserStmt->execute([$parCode, $parentEmail, $parentPassHash, 'parent']);
                    $parUserId = (int)$pdo->lastInsertId();

                    $insParentStmt->execute([$parUserId, $fatherName, $motherName, $guardianPhone, $parentEmail, $occupation, $houseNo]);
                    $parentId = (int)$pdo->lastInsertId();

                    $parentPool[] = [
                        'id' => $parentId,
                        'father_name' => $fatherName,
                        'phone' => $guardianPhone,
                        'address' => $houseNo
                    ];
                }

                // DOB and Admission Date
                $birthYear  = 2026 - $ageYears;
                $birthMonth = str_pad((string)(1 + ($studentCounter % 12)), 2, '0', STR_PAD_LEFT);
                $birthDay   = str_pad((string)(1 + (($studentCounter * 3) % 28)), 2, '0', STR_PAD_LEFT);
                $dob        = "{$birthYear}-{$birthMonth}-{$birthDay}";

                $admMonth   = ($studentCounter % 3 === 0) ? '04' : '08';
                $admDay     = str_pad((string)(1 + ($studentCounter % 25)), 2, '0', STR_PAD_LEFT);
                $admDate    = "2026-{$admMonth}-{$admDay}";

                // Student Phone (for Class 8-10 or guardian copy) & Email
                $studentPhone = $c['level'] >= 10
                    ? '0315-' . str_pad((string)(4000000 + $studentCounter * 1237 % 5999999), 7, '0', STR_PAD_LEFT)
                    : $guardianPhone;

                $loginEmail = strtolower($firstName . '.' . $lastName . '.' . $studentCounter) . '@roots.edu.pk';
                $studentEmail = $c['level'] >= 9 ? $loginEmail : null;
                $prevSchool = ($c['level'] >= 5 && $studentCounter % 3 === 0)
                    ? $previousSchools[$studentCounter % count($previousSchools)]
                    : null;

                $insUserStmt->execute([$admNo, $loginEmail, $studentPassHash, 'student']);
                $stUserId = (int)$pdo->lastInsertId();

                $insStudentStmt->execute([
                    $stUserId, $admNo, $rollNo, $c['id'], $secId, $parentId,
                    $fatherName, $firstName, $lastName, $gender, $dob, $admDate,
                    $studentPhone, $guardianPhone, $studentEmail, $houseNo, $prevSchool
                ]);
                $stId = (int)$pdo->lastInsertId();

                $allStudentsList[] = [
                    'id' => $stId,
                    'class_id' => $c['id'],
                    'section_id' => $secId,
                    'fee_structure_id' => $c['fee_structure_id'],
                    'fee_amount' => $c['fee'],
                    'adm_no' => $admNo
                ];
            }
        }
    }

    // ----------------------------------------------------------
    // STEP 7: Seed Real Operational Data (Fees, Attendance, Exams, Timetables, Homework, Circulars)
    // ----------------------------------------------------------
    echo "[7/7] Seeding real PKR fees, today's attendance, exams, timetables & circulars...\n";

    // A. Monthly Fees & Payments (Sept, Oct, Nov 2026)
    $feeStmt = $pdo->prepare("
        INSERT INTO `fees` (student_id, fee_structure_id, fee_title, month, year, amount, discount, fine, paid_amount, status, due_date)
        VALUES (?, ?, ?, ?, 2026, ?, ?, 0.00, ?, ?, ?)
    ");
    $payStmt = $pdo->prepare("
        INSERT INTO `payments` (fee_id, payment_no, amount_paid, payment_date, payment_method, transaction_id, notes, received_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $monthsConfig = [
        ['month' => 'September', 'due' => '2026-09-10', 'payDate' => '2026-09-08', 'paidPct' => 95, 'partialPct' => 5],
        ['month' => 'October',   'due' => '2026-10-10', 'payDate' => '2026-10-09', 'paidPct' => 80, 'partialPct' => 12],
        ['month' => 'November',  'due' => '2026-11-10', 'payDate' => '2026-11-11', 'paidPct' => 55, 'partialPct' => 15],
    ];
    $payMethods = ['Cash', 'Bank Transfer', 'Online', 'Cash'];
    $payCounter = 0;

    foreach ($monthsConfig as $mIdx => $mCfg) {
        foreach ($allStudentsList as $sIdx => $st) {
            $mod = ($sIdx * 7 + $mIdx * 13) % 100;
            $baseAmt = (float)$st['fee_amount'];
            $discount = ($sIdx % 10 === 0) ? 500.00 : 0.00;
            $net = $baseAmt - $discount;

            if ($mod < $mCfg['paidPct']) {
                $paid = $net;
                $status = 'Paid';
            } elseif ($mod < ($mCfg['paidPct'] + $mCfg['partialPct'])) {
                $paid = round($net * 0.5, -2);
                $status = 'Partial';
            } else {
                $paid = 0.00;
                $status = 'Unpaid';
            }

            $title = "Monthly Tuition Fee ({$mCfg['month']} 2026)";
            $feeStmt->execute([$st['id'], $st['fee_structure_id'], $title, $mCfg['month'], $baseAmt, $discount, $paid, $status, $mCfg['due']]);
            $feeId = (int)$pdo->lastInsertId();

            if ($paid > 0) {
                $payCounter++;
                $payNo = 'PAY-2026-' . str_pad((string)$payCounter, 5, '0', STR_PAD_LEFT);
                $method = $payMethods[$payCounter % count($payMethods)];
                $txId = $method === 'Cash' ? '' : 'HBL-' . (100000 + $payCounter);
                $payStmt->execute([$feeId, $payNo, $paid, $mCfg['payDate'], $method, $txId, 'Verified fee deposit', $adminId]);
            }
        }
    }

    // B. Attendance Records (Today + past 2 school days)
    $attStmt = $pdo->prepare("
        INSERT INTO `attendance` (student_id, class_id, section_id, attendance_date, status, remarks, recorded_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $attDates = [
        date('Y-m-d'),
        date('Y-m-d', strtotime('-1 day')),
        date('Y-m-d', strtotime('-2 days')),
    ];
    foreach ($attDates as $dIdx => $dt) {
        foreach ($allStudentsList as $sIdx => $st) {
            // Mark 100% of students for today and yesterday so reports & dashboard have full live coverage
            $r = ($sIdx * 17 + $dIdx * 31) % 100;
            if ($r < 88) {
                $stStatus = 'Present';
                $rem = '';
            } elseif ($r < 93) {
                $stStatus = 'Absent';
                $rem = 'Uninformed absence';
            } elseif ($r < 97) {
                $stStatus = 'Late';
                $rem = 'Arrived 10 mins after assembly';
            } else {
                $stStatus = 'Leave';
                $rem = 'Parent leave application approved';
            }
            $attStmt->execute([$st['id'], $st['class_id'], $st['section_id'], $dt, $stStatus, $rem, $adminId]);
        }
    }

    // C. Examinations, Schedule & Marks (First Term 2026 - Published)
    $pdo->prepare("
        INSERT INTO `examinations` (exam_name, exam_type, session_year, start_date, end_date, is_published)
        VALUES ('First Term Examination 2026', 'Term Exam', '2026-2027', '2026-10-12', '2026-10-24', 1),
               ('Mid-Term Assessment 2026', 'Mid Term', '2026-2027', '2026-12-07', '2026-12-18', 0)
    ")->execute();
    $term1ExamId = (int)$pdo->query("SELECT id FROM `examinations` ORDER BY id ASC LIMIT 1")->fetchColumn();

    $esStmt   = $pdo->prepare("INSERT INTO `exam_subjects` (exam_id, class_id, subject_id, exam_date, start_time, end_time, max_marks, pass_marks) VALUES (?, ?, ?, ?, '09:00:00', '12:00:00', 100.00, 33.00)");
    $markStmt = $pdo->prepare("INSERT INTO `marks` (exam_subject_id, student_id, marks_obtained, is_absent, remarks, entered_by) VALUES (?, ?, ?, ?, ?, ?)");

    foreach ($classesMap as $c) {
        $cSubs = $subjectsByClass[$c['id']] ?? [];
        $cStudents = array_filter($allStudentsList, fn($s) => $s['class_id'] === $c['id']);
        foreach ($cSubs as $subIdx => $sub) {
            if ($subIdx >= 5) break; // Schedule 5 core papers per class for First Term
            $exDate = date('Y-m-d', strtotime('2026-10-12 +' . ($subIdx * 2) . ' days'));
            $esStmt->execute([$term1ExamId, $c['id'], $sub['id'], $exDate]);
            $esId = (int)$pdo->lastInsertId();

            foreach ($cStudents as $stIdx => $st) {
                $score = 45 + (($st['id'] * 13 + $subIdx * 19) % 53); // 45 to 97
                $remark = $score >= 85 ? 'Excellent performance' : ($score >= 70 ? 'Very good' : 'Satisfactory');
                $markStmt->execute([$esId, $st['id'], $score, 0, $remark, $adminId]);
            }
        }
    }

    // D. Weekly Timetables (Monday to Friday for all 26 sections)
    $ttStmt = $pdo->prepare("
        INSERT INTO `timetables` (class_id, section_id, subject_id, teacher_id, day_of_week, start_time, end_time, room_no)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $daysList = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $slots = [
        ['08:15:00', '09:00:00'],
        ['09:00:00', '09:45:00'],
        ['09:45:00', '10:30:00'],
        ['11:00:00', '11:45:00'],
        ['11:45:00', '12:30:00'],
    ];

    foreach ($classesMap as $c) {
        $cSubs = $subjectsByClass[$c['id']] ?? [];
        if (empty($cSubs)) continue;
        foreach ([$c['sec_a'] => $c['room_a'], $c['sec_b'] => $c['room_b']] as $secId => $roomNo) {
            foreach ($daysList as $dIdx => $day) {
                foreach ($slots as $pIdx => $slot) {
                    $sub = $cSubs[($dIdx + $pIdx) % count($cSubs)];
                    $tId = $pickTeacherForSubject($sub['name'], $c['level'], $secId === $c['sec_a'] ? 0 : 1);
                    $ttStmt->execute([$c['id'], $secId, $sub['id'], $tId, $day, $slot[0], $slot[1], $roomNo]);
                }
            }
        }
    }

    // E. Homework Tasks (Recent assignments for Classes 1-10)
    $hwStmt = $pdo->prepare("
        INSERT INTO `homework` (teacher_id, class_id, section_id, subject_id, title, description, assigned_date, due_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($classesMap as $c) {
        if ($c['level'] < 4) continue;
        $cSubs = $subjectsByClass[$c['id']];
        $sub1 = $cSubs[0];
        $sub2 = $cSubs[2] ?? $cSubs[0];
        $t1 = $pickTeacherForSubject($sub1['name'], $c['level'], 0);
        $t2 = $pickTeacherForSubject($sub2['name'], $c['level'], 1);

        $hwStmt->execute([
            $t1, $c['id'], $c['sec_a'], $sub1['id'],
            "{$sub1['name']} Comprehension & Grammar Worksheet",
            "Complete exercises 1 to 4 from Chapter 5 in your neat notebook and bring for review.",
            date('Y-m-d', strtotime('-2 days')),
            date('Y-m-d', strtotime('+3 days'))
        ]);
        $hwStmt->execute([
            $t2, $c['id'], $c['sec_b'], $sub2['id'],
            "{$sub2['name']} Weekly Practice Assignment",
            "Solve all review questions at the end of Unit 4 and prepare for short class quiz.",
            date('Y-m-d', strtotime('-1 day')),
            date('Y-m-d', strtotime('+4 days'))
        ]);
    }

    // F. Pakistani School Announcements
    $annStmt = $pdo->prepare("
        INSERT INTO `announcements` (title, content, target_role, start_date, expiry_date, created_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $circulars = [
        [
            'Academic Session 2026-2027 Mid-Term Assessment Schedule',
            'The Mid-Term Examinations for Playgroup to Class 10 will commence from 7th December 2026. Parents are requested to clear all pending tuition dues before issuance of roll number slips.',
            'all',
            date('Y-m-d', strtotime('-3 days')),
            date('Y-m-d', strtotime('+30 days')),
        ],
        [
            'Parent-Teacher Meeting (PTM) — Saturday Circular',
            'Respected Parents, a Parent-Teacher Meeting will be held this Saturday from 09:00 AM to 01:30 PM at the Islamabad Main Campus to discuss First Term results and student attendance.',
            'parent',
            date('Y-m-d', strtotime('-2 days')),
            date('Y-m-d', strtotime('+20 days')),
        ],
        [
            'Faculty Staff Briefing & Marksheet Submission Deadline',
            'All subject teachers and class teachers are instructed to finalize First Term attendance registers and lab assessment marks in the portal by Friday 02:00 PM.',
            'teacher',
            date('Y-m-d', strtotime('-1 day')),
            date('Y-m-d', strtotime('+15 days')),
        ],
        [
            'Winter Uniform & School Timings Notice',
            'Students from Playgroup to Class 10 must observe full winter uniform starting Monday. Campus gate opens at 07:45 AM and assembly begins promptly at 08:00 AM.',
            'student',
            date('Y-m-d'),
            date('Y-m-d', strtotime('+45 days')),
        ],
    ];
    foreach ($circulars as $circ) {
        $annStmt->execute([$circ[0], $circ[1], $circ[2], $circ[3], $circ[4], $adminId]);
    }

    echo "\n==========================================================\n";
    echo " SEEDING COMPLETED SUCCESSFULLY!\n";
    echo "----------------------------------------------------------\n";
    echo " Classes Created  : 13 (Playgroup to Class 10)\n";
    echo " Sections Created : 26 (Section A & B per class)\n";
    echo " Teachers Created : 16 (EMP-2026-001 .. EMP-2026-016)\n";
    echo " Students Created : {$studentCounter} (ADM-2026-001 .. ADM-2026-260)\n";
    echo " Parents Created  : {$parentCounter} (PAR-2026-001 .. PAR-2026-{$parentCounter})\n";
    echo " Fee Invoices     : " . ($studentCounter * 3) . " (Sept, Oct, Nov 2026)\n";
    echo "==========================================================\n";
} catch (Exception $e) {
    fwrite(STDERR, "Seeder Error: " . $e->getMessage() . "\n");
    exit(1);
}
