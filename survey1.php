<?php
session_start();
include_once 'config/db.php';



// Check if this survey has already been submitted in the current session
$session_key = 'survey_submitted_area1';
if (isset($_SESSION[$session_key]) && $_SESSION[$session_key] === true) {
    header("Location: ../submission_success.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $questions = [];
    for ($i = 1; $i <= 35; $i++) { // Updated to 35 questions
        $q_name = 'q' . $i;
        $questions[$q_name] = isset($_POST[$q_name]) ? (int)$_POST[$q_name] : null;
    }

    $columns = implode(', ', array_keys($questions));
    $placeholders = implode(', ', array_fill(0, count($questions), '?'));
    $values = array_values($questions);

    $sql = "INSERT INTO area1_responses ($columns, submitted_at) VALUES ($placeholders, NOW())";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $types = str_repeat('i', count($questions)); // 'i' for integer questions
        $stmt->bind_param($types, ...$values);

        if ($stmt->execute()) {
            // Set session flag to prevent re-submission
            $_SESSION[$session_key] = true;
            // Redirect to a thank you page or results page
            header("Location: submission_success.php");
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Error preparing statement: " . $conn->error;
    }
    $conn->close();
}

function render_rating($name) {
    $labels = [
        5 => '5',
        4 => '4',
        3 => '3',
        2 => '2',
        1 => '1',
    ];
    echo '<div class="rating-bar">';
    foreach ($labels as $val => $label) {
        echo '<input type="radio" id="'.$name.'_'.$val.'" name="'.$name.'" value="'.$val.'" required>';
        echo '<label for="'.$name.'_'.$val.'">'.$label.'</label>';
    }
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Evaluation (Classroom and Clinical)</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f6f8fa;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 700px;
            margin: 32px auto;
            background: #fff;
            padding: 24px 32px;
            border-radius: 14px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
        }
        h2 {
            text-align: center;
            margin-bottom: 18px;
            font-weight: 600;
            color: #2d3a4a;
        }
        h3 {
            text-align: left;
            margin: 32px 0 18px 0;
            font-size: 1.15rem;
            color: #3b4a5a;
            font-weight: 500;
        }
        .rating-guide {
            background: #f0f4fa;
            border-left: 4px solid #186098;
            padding: 12px 18px;
            margin-bottom: 28px;
            font-size: 15px;
            color: #3b4a5a;
        }
        form {
            margin: 0;
        }
        .section {
            margin-bottom: 18px;
        }
        .question-card {
            background: #f8fafc;
            border-radius: 10px;
            box-shadow: 0 1px 4px rgba(80,120,200,0.04);
            padding: 18px 16px 12px 16px;
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .question-card label {
            font-weight: 400;
            color: #2d3a4a;
            font-size: 1rem;
            margin-bottom: 0;
        }
        .rating-bar {
            display: flex;
            gap: 10px;
            margin-top: 2px;
            justify-content: center;
        }
        .rating-bar input[type="radio"] {
            display: none;
        }
        .rating-bar label {
            display: inline-block;
            background: #e3eafc;
            color: #3b4a5a;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s, color 0.2s, box-shadow 0.2s;
            font-weight: 500;
            border: 1.5px solid #c3d2f7;
            min-width: 32px;
            text-align: center;
            box-shadow: 0 1px 2px rgba(80,120,200,0.04);
        }
        .rating-bar input[type="radio"]:checked + label {
            background: #186098;
            color: #fff;
            border-color: #186098;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(80,120,200,0.10);
        }
        .rating-bar label:hover, .rating-bar label:focus {
            background: #124C7A;
            color: #fff;
            outline: none;
        }
        button {
            background: linear-gradient(90deg, #186098 60%, #124C7A 100%);
            color: #fff;
            border: none;
            padding: 14px 0;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin: 32px 0 0 0;
            box-shadow: 0 2px 8px rgba(80,120,200,0.08);
            transition: background 0.2s;
        }
        button:hover {
            background: linear-gradient(90deg, #124C7A 60%, #186098 100%);
        }
        @media (max-width: 1024px) {
            .container {
                max-width: 90%;
                margin: 20px auto;
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .container {
                max-width: 95%;
                margin: 15px auto;
                padding: 15px;
            }
            h2 {
                font-size: 1.8rem;
            }
            h3 {
                font-size: 1.1rem;
            }
            .rating-guide, .standard-desc, .question-card label {
                font-size: 0.95rem;
            }
            .rating-bar label {
                padding: 6px 12px;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                max-width: 100%;
                margin: 0;
                padding: 10px;
                border-radius: 0;
                box-shadow: none;
            }
            h2 {
                font-size: 1.5rem;
                margin-bottom: 15px;
            }
            h3 {
                font-size: 1rem;
                margin: 25px 0 15px 0;
            }
            .rating-guide, .standard-desc, .question-card label {
                font-size: 0.9rem;
            }
            .question-card {
                padding: 15px;
            }
            .rating-bar {
                flex-wrap: wrap;
                justify-content: center;
                gap: 8px;
            }
            .rating-bar label {
                padding: 5px 10px;
                font-size: 0.85rem;
                min-width: 28px;
            }
            button {
                padding: 12px 0;
                font-size: 1rem;
                margin-top: 25px;
            }
        }
        .standard-box {
            background: #eaf3ff;
            border-left: 4px solid #186098;
            padding: 14px 18px 10px 18px;
            margin-bottom: 18px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(80,120,200,0.04);
        }
        .standard-title {
            font-weight: 600;
            color: #186098;
            font-size: 1.05rem;
            margin-bottom: 4px;
        }
        .standard-desc {
            color: #3b4a5a;
            font-size: 0.98rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Faculty Evaluation (Classroom and Clinical)</h2>
        <div class="rating-guide">
            <strong>Rating Guide:</strong><br>
            5 – Excellent : Exceeds expectations; serves as model of best practice<br>
            4 – Very Good : Consistently meets expectations at a high level<br>
            3 – Satisfactory : Meets basic expectations with minor areas for improvement<br>
            2 – Needs Improvement : Often below expectations; requires support and development<br>
            1 – Unsatisfactory : Consistently fails to meet expectations
        </div>
        <form method="post" action="">
            <div class="section">
                <h3>1. Planning and Preparation</h3>
                <div class="standard-box">
                    <div class="standard-title">Focus:</div>
                    <div class="standard-desc">Lesson and clinical instruction design aligned with OBE, CHED PSG, and PHC principles.</div>
                </div>
                <div class="question-card">
                    <label>1. Prepares lesson/rotation plans with clear learning outcomes (cognitive, psychomotor, affective).</label>
                    <?php render_rating('q1'); ?>
                </div>
                <div class="question-card">
                    <label>2. Aligns content and learning activities with CHED PSG competencies and PHC principles.</label>
                    <?php render_rating('q2'); ?>
                </div>
                <div class="question-card">
                    <label>3. Selects appropriate teaching-learning strategies and materials.</label>
                    <?php render_rating('q3'); ?>
                </div>
                <div class="question-card">
                    <label>4. Designs learning activities that promote critical thinking and problem-solving.</label>
                    <?php render_rating('q4'); ?>
                </div>
                <div class="question-card">
                    <label>5. Plans learning experiences appropriate to student level and learning style.</label>
                    <?php render_rating('q5'); ?>
                </div>
            </div>
            <div class="section">
                <h3>2. Content Expertise / Mastery</h3>
                <div class="standard-box">
                    <div class="standard-title">Focus:</div>
                    <div class="standard-desc">Command of subject matter and integration of theory, evidence-based data, and community context.</div>
                </div>
                <div class="question-card">
                    <label>1. Demonstrates mastery and accuracy of subject matter.</label>
                    <?php render_rating('q6'); ?>
                </div>
                <div class="question-card">
                    <label>2. Integrates updated scientific, clinical, and community-based evidence.</label>
                    <?php render_rating('q7'); ?>
                </div>
                <div class="question-card">
                    <label>3. Relates theoretical concepts to clinical or community realities.</label>
                    <?php render_rating('q8'); ?>
                </div>
                <div class="question-card">
                    <label>4. Encourages application of knowledge to address local health needs.</label>
                    <?php render_rating('q9'); ?>
                </div>
                <div class="question-card">
                    <label>5. Demonstrates ethical and professional behavior as a role model.</label>
                    <?php render_rating('q10'); ?>
                </div>
            </div>
            <div class="section">
                <h3>3. Teaching and Facilitation Skills</h3>
                <div class="standard-box">
                    <div class="standard-title">Focus:</div>
                    <div class="standard-desc">Ability to engage students using effective instructional methods.</div>
                </div>
                <div class="question-card">
                    <label>1. Uses varied teaching strategies (lecture, case method, simulation, bedside teaching).</label>
                    <?php render_rating('q11'); ?>
                </div>
                <div class="question-card">
                    <label>2. Communicates ideas clearly and confidently.</label>
                    <?php render_rating('q12'); ?>
                </div>
                <div class="question-card">
                    <label>3. Stimulates analytical, reflective, and critical thinking.</label>
                    <?php render_rating('q13'); ?>
                </div>
                <div class="question-card">
                    <label>4. Encourages student participation, collaboration, and independent learning.</label>
                    <?php render_rating('q14'); ?>
                </div>
                <div class="question-card">
                    <label>5. Integrates digital tools and technology-enhanced learning effectively.</label>
                    <?php render_rating('q15'); ?>
                </div>
            </div>
            <div class="section">
                <h3>4. Assessment and Feedback</h3>
                <div class="standard-box">
                    <div class="standard-title">Focus:</div>
                    <div class="standard-desc">Fairness, validity, and alignment of assessments with outcomes and competencies.</div>
                </div>
                <div class="question-card">
                    <label>1. Uses a variety of assessment methods appropriate to course outcomes (written, OSCE, clinical evaluation).</label>
                    <?php render_rating('q16'); ?>
                </div>
                <div class="question-card">
                    <label>2. Provides timely, constructive feedback to guide learning.</label>
                    <?php render_rating('q17'); ?>
                </div>
                <div class="question-card">
                    <label>3. Ensures fairness, transparency, and objectivity in grading.</label>
                    <?php render_rating('q18'); ?>
                </div>
                <div class="question-card">
                    <label>4. Measures cognitive, psychomotor, and affective learning outcomes.</label>
                    <?php render_rating('q19'); ?>
                </div>
                <div class="question-card">
                    <label>5. Uses assessment results to improve teaching effectiveness.</label>
                    <?php render_rating('q20'); ?>
                </div>
            </div>
            <div class="section">
                <h3>5. Learning Environment and Student Engagement</h3>
                <div class="standard-box">
                    <div class="standard-title">Focus:</div>
                    <div class="standard-desc">Classroom, ward, or community environment that promotes inclusivity, respect, and motivation.</div>
                </div>
                <div class="question-card">
                    <label>1. Establishes a safe, respectful, and inclusive learning atmosphere.</label>
                    <?php render_rating('q21'); ?>
                </div>
                <div class="question-card">
                    <label>2. Manages class or clinical time effectively and efficiently.</label>
                    <?php render_rating('q22'); ?>
                </div>
                <div class="question-card">
                    <label>3. Demonstrates empathy, patience, and fairness toward students.</label>
                    <?php render_rating('q23'); ?>
                </div>
                <div class="question-card">
                    <label>4. Encourages teamwork and interprofessional collaboration.</label>
                    <?php render_rating('q24'); ?>
                </div>
                <div class="question-card">
                    <label>5. Fosters student motivation, confidence, and accountability.</label>
                    <?php render_rating('q25'); ?>
                </div>
            </div>
            <div class="section">
                <h3>6. Professionalism and Commitment</h3>
                <div class="standard-box">
                    <div class="standard-title">Focus:</div>
                    <div class="standard-desc">Ethical behavior, responsibility, and alignment with institutional mission and PHC advocacy.</div>
                </div>
                <div class="question-card">
                    <label>1. Demonstrates punctuality, preparedness, and reliability.</label>
                    <?php render_rating('q26'); ?>
                </div>
                <div class="question-card">
                    <label>2. Observes ethical standards and models professional conduct.</label>
                    <?php render_rating('q27'); ?>
                </div>
                <div class="question-card">
                    <label>3. Participates actively in institutional, research, or community extension activities.</label>
                    <?php render_rating('q28'); ?>
                </div>
                <div class="question-card">
                    <label>4. Promotes DMSFI’s mission, vision, and PHC values.</label>
                    <?php render_rating('q29'); ?>
                </div>
                <div class="question-card">
                    <label>5. Engages in continuing professional education and lifelong learning.</label>
                    <?php render_rating('q30'); ?>
                </div>
            </div>
            <div class="section">
                <h3>7. Reflective Practice and Continuous Improvement</h3>
                <div class="standard-box">
                    <div class="standard-title">Focus:</div>
                    <div class="standard-desc">The teacher’s commitment to self-evaluation, peer feedback, and ongoing professional development.</div>
                </div>
                <div class="question-card">
                    <label>1. Reflects on teaching practices and student feedback.</label>
                    <?php render_rating('q31'); ?>
                </div>
                <div class="question-card">
                    <label>2. Accepts feedback positively and acts on it for improvement.</label>
                    <?php render_rating('q32'); ?>
                </div>
                <div class="question-card">
                    <label>3. Participates in peer evaluation and mentoring.</label>
                    <?php render_rating('q33'); ?>
                </div>
                <div class="question-card">
                    <label>4. Engages in research, innovation, or quality improvement projects.</label>
                    <?php render_rating('q34'); ?>
                </div>
                <div class="question-card">
                    <label>5. Continuously seeks ways to enhance teaching effectiveness.</label>
                    <?php render_rating('q35'); ?>
                </div>
            </div>
            <button type="submit">Submit Survey</button>
        </form>
    </div>
</body>
</html>
