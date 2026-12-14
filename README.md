# SciPlus | Adaptive Science Lab

Course project for Dr. Sohail Iqbal. This repository contains the PHP and JavaScript prototype. Use fictional data.

## Problem and audience
SciPlus is an AI-powered adaptive virtual science laboratory designed for students in Grades 6–12. The current prototype focuses on Grades 9–10, demonstrating the platform's core functionality through interactive Physics and Chemistry simulations, personalized learning pathways, AI-supported tutoring, and formative assessments. The broader vision is to expand the platform across Grades 6–12, providing curriculum-aligned, accessible, and differentiated science education that accommodates diverse learning abilities, learning speeds, and resource availability.

## Environment and approach

The project uses two custom browser simulations. The Venturi tube assumes steady, ideal incompressible flow at equal elevation. The water model illustrates phase changes at atmospheric pressure. A separate ideal gas calculation uses PV = nRT. The particle motion is illustrative.

Each module has 5 diagnostic items, 10 practice items, 5 independent questions and 5 distinct narrated lessons. The diagnostic counts correct answers and selects video index min(score, 4). Scores 0, 1, 2, 3 and 4–5 map to Beginner, Guided, Intermediate, Advanced and Fast learner. Students can override the recommendation. This is a fixed rule. The trained SciGuide classifier described below handles free-text questions separately.

## Narrated science lessons

Each subject includes five different 30–34 second lessons. The diagnostic recommends a starting level. Students can switch levels in **Learn**, play a captioned video with English synthetic narration, open **Read transcript**, or use **Read illustrated lesson** to move through six steps at their own pace.

| Level | Physics | Chemistry |
| --- | --- | --- |
| Beginner | The garden hose (30 s) | One substance, three states (30 s) |
| Guided | Follow the gold dot (30 s) | Where can particles move? (30 s) |
| Intermediate | Read the pressure gauges (30 s) | The heating curve (33 s) |
| Advanced | From diameter to pressure (34 s) | Where does the energy go? (31 s) |
| Fast learner | Design a flow meter (32 s) | How a refrigerator moves heat (32 s) |

For an existing installation, first back up the site privately. Copy the 40 lesson media files from `public/` (10 MP4s, 10 WebMs, 10 covers and 10 illustrated sheets) and then replace `index.html`. Keep the existing API, tutor scripts, private configuration and database. Refresh the browser and check both subjects. The video update does not change the classifier or its test results.

## Installation

1. Install the software listed in requirements.txt. Create a fresh empty MySQL or MariaDB database and a dedicated local user with permission to create tables, read and write in that database.
2. In the repository folder run `php configure.php` in a private terminal. Enter local database details. Input is visible. Save the generated teacher password privately. Never commit public/config.php or record this step.
3. Run `php -S 127.0.0.1:8000 -t public`. Open http://127.0.0.1:8000 in a browser. Tables are created automatically.
4. Sign in as `teacher`, select My classroom, create a class and assign Physics. In a private browser window choose New student, use a fictional nickname and a new password of at least 10 characters. Try an incorrect class code first, then the correct one.
5. Complete the diagnostic, watch the recommended lesson, record a trial and submit an explanation. Refresh the teacher dashboard, review the student and send feedback. Reload the student dashboard to check persistence. Stop the local server with Ctrl+C.

## Files

- public/index.html contains the dashboards, simulation equations, adaptive rules and question banks.
- public/api.php handles sessions, registration, database tables and saved work.
- The first digit of each media file indicates Physics (0) or Chemistry (1). The second is the level index. MP4 and WebM provide video playback. Each JPG cover has a matching -steps.jpg sheet for illustrated reading.

## AI approach and evaluation

SciGuide classifies short English questions and retrieves a prepared science prompt. In Experiment, type a question and select **Find a hint**. The same control appears in Explain. The browser runs the model locally. This is supervised NLP classification with prepared feedback. The classifier itself does not generate new text. An optional browser model supports generation as described below. Video selection is a separate score rule.

We chose multinomial Naive Bayes because a small labelled collection can be represented by word counts, each prediction can be explained from those counts, and the trained parameters fit in a small browser script. No model server, paid API or GPU is needed. The trade-off is that word order and context are lost.

### Data and reproducibility

SciPlus Question Set v1 consists of 96 synthetic English examples created with OpenAI assistance for this prototype, distributed under the repository rights notice. No student records were used. Each category has 10 training examples and 6 separate test examples. Each training line in questions.txt contains a label, baseline keywords and examples separated by vertical bars. Each test.txt line contains a label followed by examples. Both sets were written in the same development session. Test labels have no independent expert validation.

Run `python evaluate.py` from this folder using Python 3.9 or later. On Windows use `py evaluate.py`. No Python packages are required. The script trains on questions.txt, writes public/sciguide.js from the learned weights and predict.js, and evaluates test.txt. It prints scores and errors and writes results.csv. To add a live terminal example, run `python evaluate.py "Why did the gauge reading fall?"`.

Both methods lowercase text, extract English letter sequences and remove a fixed list of common words. The baseline counts distinct matching keywords per class. The model uses 134 training vocabulary terms, equal class priors and add-one smoothing. For each known question word, add the log of (its class count + 1) divided inside the logarithm by (total word count in that class + 134). The largest sum wins. Unknown words contribute zero. Ties including no evidence return other. The browser uses the same weights. The interface maps the predicted category to a fixed hint or clarification request.

### Results

Accuracy is the fraction of questions assigned the intended category. Both systems were evaluated on the same 36 questions. Counts below show correct predictions.

| Expected topic | Keywords | Naive Bayes |
|---|---:|---:|
| Flow speed | 3/6 | 6/6 |
| Static pressure | 3/6 | 5/6 |
| State changes | 3/6 | 6/6 |
| Particle motion | 1/6 | 4/6 |
| Gas law | 3/6 | 5/6 |
| Other | 5/6 | 5/6 |
| Overall | 18/36 (50.0%) | 31/36 (86.1%) |

The model correctly routed 13 additional questions, a gain of 36.1 percentage points. The baseline missed “Why did the gauge reading fall?” because none of its pressure terms matched. The model learned from related gauge examples. “What is the arrangement in a crystal?” was labelled particle motion but both systems returned other. The training vocabulary has “arranged” and no “crystal”. In another error, a question about ear pressure on a plane received gas-law guidance. See results.csv for all five model errors.

These scores measure agreement with synthetic labels. They cannot establish improved learning, quality of video recommendations or performance on actual students. Collect consented, anonymized questions, have independent educators label them and compare on a new set before claiming classroom performance. Add paraphrases and an uncertainty threshold for ambiguous prompts. Scores are computed in the browser, so use this system for low-stakes demonstrations only.

### Verification

A fresh local installation with PHP 8.4, MariaDB 11.8 and Chromium passed teacher login, class creation, assignment, separate student registration, diagnostic submission and teacher feedback retrieval. Browser predictions matched the Python predictions on all 36 test questions. The hosted update requires a separate upload and check.

## Team contributions and credits

| Team Member | Contribution |
|---|---|
| Dua Awais | Project conceptualization, application design and development, AI integration, virtual simulations, adaptive learning mechanisms, database management, testing, quantitative evaluation, website deployment, GitHub repository management, documentation and presentation preparation. |
| Asim Farooq | Joint production of the YouTube project demonstration video. |
| Khazima Gul | Joint production of the YouTube project demonstration video. |

### Tools and credits

OpenAI ChatGPT and Codex assisted with software development, the classifier, synthetic questions, evaluation, documentation, media and testing. The science simulations use the continuity equation, Bernoulli’s equation and ideal gas law. The clips were rendered using Python, Pillow and FFmpeg with DejaVu Sans. The application uses PHP, PDO and MySQL-compatible storage. No external student dataset or pretrained language model was used for the classifier.

## Lab Coach extension

Choose Experiment. In Explore your reasoning, try “I think water slows down in a narrower pipe.” Select Check my idea. This guided mode uses four explicit patterns for possible misconceptions, a prepared Socratic question and support selected from the latest diagnostic. The formula practice generator varies numerical values, adjusts difficulty and gives staged feedback. It runs without a language model.

The optional Ask on-device AI button uses Chrome’s Prompt API on compatible devices. The first use may download a large model. If unavailable, use guided mode. For generation, tutor.js retrieves one of five short project-authored English lesson cards using subject filtering, word overlap and a classifier vote or a matched misconception rule. The browser sends that passage, current valid experiment reading when available, support level and question to the local model. This is a small retrieval-augmented prototype. There is no external textbook index or verified curriculum mapping. Outputs can hallucinate. A displayed source is the input passage, not proof of correctness.

The 86.1% result applies only to the original classifier. The retrieval rules, misconception detection, adaptive questions and generated explanations have no measured accuracy. Guided behavior was tested locally. The model interface was exercised using a test double, so real Gemini Nano output requires testing on compatible hardware. Use only fictional examples for the demo.

Chrome documentation: https://developer.chrome.com/docs/ai/prompt-api and https://developer.chrome.com/docs/ai/get-started


## Application Features and User Access Guide

### Live Application

Access SciPlus here:
https://scipluslab.page.gd/

SciPlus provides separate student and teacher dashboards
with role-based access and database-supported progress tracking.

### 1. Teacher Login

1. Open the live application.
2. Enter the username `teacher`.
3. Enter the teacher password provided privately by the project team.
4. Click **Sign in**.
5. Access the Teacher Dashboard.

Teacher credentials are configured during installation and
are kept private for security purposes.

### 2. Creating a Classroom

1. Sign in using the teacher account.
2. Click **My classroom**.
3. Select Grade 9 or Grade 10.
4. Click **Create classroom**.
5. Copy the generated class code.
6. Share the class code with students.
7. Assign the relevant science lesson.

### 3. Student Account Registration

1. Open the live application.
2. Click **New student**.
3. Choose a unique username or nickname.
4. Create a password containing at least 10 characters.
5. Enter the class code provided by the teacher.
6. Click **Create student account**.
7. Access the Student Dashboard.

Usernames must contain 3–30 letters, numbers or
underscores and begin with a letter.

### 4. Returning Student Login

1. Open the live application.
2. Enter the registered username and password.
3. Click **Sign in**.
4. Resume learning and review saved progress.

A class code is not required for subsequent logins.

## Student Dashboard

The Student Dashboard supports independent and
personalized science learning.

Students can:

- Access Physics and Chemistry learning modules.
- View assigned lessons.
- Complete diagnostic assessments.
- Receive recommended learning videos.
- Select from five instructional levels.
- Perform interactive virtual experiments.
- Manipulate scientific variables.
- Record predictions and experimental observations.
- Receive AI-supported instructional guidance.
- Generate additional practice questions.
- Complete formative assessments.
- Review assessment scores and learning progress.
- Access teacher feedback.
- Submit scientific explanations and reflections.

## Teacher Dashboard

The Teacher Dashboard supports classroom management,
learning analytics and individualized instructional support.

Teachers can:

- Create and manage virtual classrooms.
- Generate classroom access codes.
- Assign science lessons.
- Monitor enrolled students.
- Review individual student progress.
- View diagnostic and practice scores.
- Monitor experimental trials.
- Review student explanations and reflections.
- Provide individualized feedback.
- Identify learners requiring additional support.
- Preview instructional videos and simulations.

### Learning Analytics

The Teacher Dashboard displays:

- Total number of classrooms.
- Total number of learners.
- Mean assessment score.
- Number of learners scoring below 3 out of 5.
- Individual diagnostic and assessment performance.
- Experimental participation and recorded trials.

## Adaptive Learning Pathway

Each science module provides five instructional levels.

| Diagnostic Score | Recommended Level |
|---|---|
| 0/5 | Beginner |
| 1/5 | Guided |
| 2/5 | Intermediate |
| 3/5 | Advanced |
| 4–5/5 | Fast Learner |

Students may override the recommended level according
to their individual learning preferences.

Video recommendations use predefined decision rules.
The machine learning classifier operates separately
within the instructional tutoring component.

## Interactive Learning Cycle

Students progress through six instructional stages.

| Stage | Learning Activity |
|---|---|
| Learn | Watch differentiated instructional videos |
| Predict | Formulate scientific predictions |
| Experiment | Manipulate variables and observe outcomes |
| Explain | Construct scientific explanations |
| Assess | Complete formative assessments |
| Reflect | Evaluate understanding and learning experiences |

## AI-Supported Learning Features

SciPlus integrates the following instructional capabilities:

- Machine learning-based question classification.
- Personalized scientific guidance.
- Socratic questioning.
- Rule-based misconception identification.
- Adaptive instructional scaffolding.
- Automatically generated numerical practice questions.
- Retrieval of relevant science lesson content.
- Optional retrieval-augmented generative explanations
  on compatible devices.

The core instructional features remain available when
the optional on-device generative AI model is unavailable.

## Instructions for Evaluators

To evaluate both dashboards simultaneously:

1. Open the teacher account in a regular browser window.
2. Create a classroom and copy its class code.
3. Open a separate Incognito or Private browser window.
4. Register a student using the generated class code.
5. Complete a diagnostic assessment and experiment.
6. Return to the Teacher Dashboard and click Refresh.
7. Review the student's progress and provide feedback.
8. Refresh the Student Dashboard to verify feedback delivery.

Please use fictional student information during evaluation.

Teacher login credentials will be shared privately
with the instructor upon request.

## Demo checks
The December update shows the last two trials during Explain, disables invalid trial recording and omits inactive gas controls from new liquid and ice readings. It skips misconception flags for several common negations and declines selected unrelated topics. These are limited language rules. They do not establish correctness, and other false positives or missed misconceptions are possible. The classifier evaluation is unchanged. Model preparation and response generation have separate timeout limits. Real on-device generation still needs verification on supported hardware.


