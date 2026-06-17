<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ─────────────────────────────────────────────
// 1. DISEASE DATABASE WITH SYMPTOM KEYWORDS
//    Each disease has a list of symptom keywords.
//    Matching is done case-insensitively by substring.
// ─────────────────────────────────────────────
$diseaseDatabase = [
    [
        "name"       => "COVID-19",
        "specialist" => "Infectious Disease Specialist",
        "severity"   => "High",
        "category"   => "viral",
        "symptoms"   => [
            "fever", "dry cough", "loss of taste", "loss of smell",
            "shortness of breath", "fatigue", "body ache", "chills",
            "breathing difficulty", "chest pain", "sore throat", "weakness"
        ]
    ],
    [
        "name"       => "Influenza (Flu)",
        "specialist" => "General Physician",
        "severity"   => "Moderate",
        "category"   => "viral",
        "symptoms"   => [
            "fever", "chills", "body ache", "headache", "fatigue",
            "sore throat", "runny nose", "muscle pain", "weakness",
            "mild cough", "vomiting", "loss of appetite"
        ]
    ],
    [
        "name"       => "Pneumonia",
        "specialist" => "Pulmonologist",
        "severity"   => "High",
        "category"   => "lung",
        "symptoms"   => [
            "fever", "chest pain", "shortness of breath", "rapid breathing",
            "cough", "fatigue", "chills", "breathing difficulty",
            "chest pressure", "chest tightness", "weakness"
        ]
    ],
    [
        "name"       => "Asthma",
        "specialist" => "Pulmonologist",
        "severity"   => "Moderate",
        "category"   => "lung",
        "symptoms"   => [
            "wheezing", "shortness of breath", "chest tightness",
            "night coughing", "cough", "breathing difficulty",
            "chest pressure", "sleep issues", "anxiety", "fatigue"
        ]
    ],
    [
        "name"       => "Heart Disease",
        "specialist" => "Cardiologist",
        "severity"   => "Critical",
        "category"   => "heart",
        "symptoms"   => [
            "chest pain", "shortness of breath", "pain in left arm",
            "tightness in chest", "dizziness", "fatigue", "sweating",
            "nausea", "jaw pain", "high blood pressure", "restlessness",
            "anxiety", "weakness"
        ]
    ],
    [
        "name"       => "Hypertension",
        "specialist" => "Cardiologist",
        "severity"   => "High",
        "category"   => "heart",
        "symptoms"   => [
            "headache", "dizziness", "high blood pressure", "nosebleeds",
            "vision problems", "chest pain", "fatigue", "anxiety",
            "restlessness", "sweating", "irritability"
        ]
    ],
    [
        "name"       => "Diabetes",
        "specialist" => "Endocrinologist",
        "severity"   => "High",
        "category"   => "endocrine",
        "symptoms"   => [
            "frequent urination", "increased thirst", "increased hunger",
            "blurred vision", "slow healing wounds", "tingling feet",
            "weight loss", "fatigue", "dry mouth", "weakness",
            "headache", "sweating"
        ]
    ],
    [
        "name"       => "Migraine",
        "specialist" => "Neurologist",
        "severity"   => "Moderate",
        "category"   => "brain",
        "symptoms"   => [
            "severe headache", "throbbing pain", "light sensitivity",
            "sound sensitivity", "nausea", "vomiting", "blurred vision",
            "dizziness", "headache", "neck stiffness", "fatigue",
            "mood swings"
        ]
    ],
    [
        "name"       => "Dengue",
        "specialist" => "Infectious Disease Specialist",
        "severity"   => "High",
        "category"   => "viral",
        "symptoms"   => [
            "high fever", "severe headache", "joint pain", "muscle pain",
            "skin rash", "eye pain", "nausea", "vomiting", "fatigue",
            "body ache", "weakness", "loss of appetite"
        ]
    ],
    [
        "name"       => "Malaria",
        "specialist" => "Infectious Disease Specialist",
        "severity"   => "High",
        "category"   => "viral",
        "symptoms"   => [
            "fever", "chills", "sweating", "headache", "nausea",
            "vomiting", "muscle pain", "fatigue", "body ache",
            "weakness", "loss of appetite", "diarrhea"
        ]
    ],
    [
        "name"       => "Gastric Ulcer",
        "specialist" => "Gastroenterologist",
        "severity"   => "Moderate",
        "category"   => "digestive",
        "symptoms"   => [
            "stomach pain", "burning sensation", "acidity", "bloating",
            "indigestion", "nausea", "vomiting", "loss of appetite",
            "stomach cramps", "abdominal pain", "fatigue", "headache"
        ]
    ],
    [
        "name"       => "Liver Disease",
        "specialist" => "Hepatologist",
        "severity"   => "High",
        "category"   => "digestive",
        "symptoms"   => [
            "yellow skin", "abdominal pain", "swelling", "dark urine",
            "pale stool", "chronic fatigue", "nausea", "vomiting",
            "loss of appetite", "fatigue", "weakness", "fever"
        ]
    ],
    [
        "name"       => "Kidney Infection",
        "specialist" => "Nephrologist",
        "severity"   => "High",
        "category"   => "kidney",
        "symptoms"   => [
            "severe back pain", "pain during urination", "blood in urine",
            "frequent urination", "nausea", "vomiting", "fever",
            "chills", "lower abdomen pain", "fatigue", "weakness", "sweating"
        ]
    ],
    [
        "name"       => "Anxiety Disorder",
        "specialist" => "Psychiatrist",
        "severity"   => "Moderate",
        "category"   => "mental",
        "symptoms"   => [
            "excessive worry", "restlessness", "rapid heartbeat", "sweating",
            "trembling", "shortness of breath", "panic attacks", "anxiety",
            "sleep issues", "irritability", "fatigue", "dizziness",
            "mood swings"
        ]
    ],
    [
        "name"       => "Depression",
        "specialist" => "Psychiatrist",
        "severity"   => "Moderate",
        "category"   => "mental",
        "symptoms"   => [
            "persistent sadness", "loss of interest", "sleep disturbance",
            "low energy", "hopelessness", "difficulty concentrating",
            "appetite change", "fatigue", "weakness", "anxiety",
            "mood swings", "irritability", "sleep problems"
        ]
    ],
    [
        "name"       => "Arthritis",
        "specialist" => "Orthopedic Surgeon",
        "severity"   => "Moderate",
        "category"   => "bones",
        "symptoms"   => [
            "joint pain", "muscle pain", "swelling", "fatigue",
            "weakness", "stiffness", "limited mobility", "tenderness",
            "body pain", "headache"
        ]
    ]
];

// ─────────────────────────────────────────────
// 2. PRIORITY RULES — Boost score for critical symptom combos
// ─────────────────────────────────────────────
$priorityRules = [
    "heart" => ["chest pain", "shortness of breath", "pain in left arm", "tightness in chest"],
    "lung"  => ["breathing difficulty", "rapid breathing", "wheezing", "chest pressure"],
    "viral" => ["fever", "body ache", "weakness", "chills"],
    "mental"=> ["persistent sadness", "excessive worry", "panic attacks", "hopelessness", "anxiety"]
];

// ─────────────────────────────────────────────
// 3. READ INPUT
// ─────────────────────────────────────────────
$input = json_decode(file_get_contents("php://input"), true);
$selectedSymptoms = isset($input['symptoms']) ? $input['symptoms'] : [];

// Normalize selected symptoms to lowercase
$normalizedSelected = array_map('strtolower', $selectedSymptoms);

// ─────────────────────────────────────────────
// 4. MATCHING ALGORITHM
// ─────────────────────────────────────────────
$results = [];

foreach ($diseaseDatabase as $disease) {
    $totalDiseaseSymptoms = count($disease['symptoms']);
    $matchedCount = 0;

    foreach ($disease['symptoms'] as $dSymptom) {
        $dLower = strtolower($dSymptom);
        foreach ($normalizedSelected as $uSymptom) {
            // Check substring match in both directions for flexibility
            if (
                strpos($uSymptom, $dLower) !== false ||
                strpos($dLower, $uSymptom) !== false
            ) {
                $matchedCount++;
                break; // count each disease symptom once
            }
        }
    }

    if ($totalDiseaseSymptoms === 0) continue;

    $matchPercent = round(($matchedCount / $totalDiseaseSymptoms) * 100);

    // Apply priority boost
    $categoryRuleSymptoms = isset($priorityRules[$disease['category']]) ? $priorityRules[$disease['category']] : [];
    $priorityHit = false;
    foreach ($categoryRuleSymptoms as $pSym) {
        foreach ($normalizedSelected as $uSym) {
            if (strpos($uSym, strtolower($pSym)) !== false || strpos(strtolower($pSym), $uSym) !== false) {
                $priorityHit = true;
                break 2;
            }
        }
    }
    if ($priorityHit && $matchPercent > 0) {
        $matchPercent = min(100, $matchPercent + 10); // +10% boost for priority category
    }

    // Only include if >= 30% match
    if ($matchPercent >= 30) {
        $results[] = [
            "disease"    => $disease['name'],
            "probability"=> $matchPercent,
            "specialist" => $disease['specialist'],
            "severity"   => $disease['severity'],
            "matched"    => $matchedCount,
            "total"      => $totalDiseaseSymptoms
        ];
    }
}

// ─────────────────────────────────────────────
// 5. SORT BY MATCH PERCENTAGE & TAKE TOP 3
// ─────────────────────────────────────────────
usort($results, function($a, $b) {
    return $b['probability'] - $a['probability'];
});

$topResults = array_slice($results, 0, 3);

// ─────────────────────────────────────────────
// 6. RESPOND
// ─────────────────────────────────────────────
echo json_encode([
    "status"          => "success",
    "symptom_count"   => count($selectedSymptoms),
    "results"         => $topResults,
    "no_match"        => count($topResults) === 0
]);
?>
