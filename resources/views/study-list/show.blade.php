<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo-Tunotes.png') }}">
    <title>TuNotes | Detail Study List</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/DetailStudyList.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="topbar__inner">
            <a href="{{ route('study-list.page') }}" class="back-link">
                <i class="fa-solid fa-arrow-left"></i> Back to Study List
            </a>
            <button type="button" class="btn btn--primary" id="btnEditCourse">
                <i class="fa-regular fa-pen-to-square"></i> <span>Edit Course Info</span>
            </button>
        </div>
    </header>

    <main class="page">
        <p class="page-message" id="pageMessage">Memuat data mata kuliah...</p>

        <section class="course-card" id="courseCard" hidden>
            <div class="course-card__head">
                <div>
                    <h1 class="course-title" id="courseName"></h1>
                    <p class="course-sub" id="courseSub"></p>
                </div>
                <span class="status-pill" id="courseStatus"></span>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <span class="info-icon"><i class="fa-solid fa-chalkboard-user"></i></span>
                    <div>
                        <p class="info-label">Instructor</p>
                        <p class="info-value" id="courseLecturer"></p>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-icon"><i class="fa-solid fa-location-dot"></i></span>
                    <div>
                        <p class="info-label">Location</p>
                        <p class="info-value" id="courseLocation"></p>
                    </div>
                </div>
                <div class="info-item">
                    <span class="info-icon"><i class="fa-solid fa-calendar-days"></i></span>
                    <div>
                        <p class="info-label">Start Date</p>
                        <p class="info-value" id="courseStart"></p>
                    </div>
                </div>
            </div>

            <div class="course-link" id="courseLinkRow">
                <i class="fa-solid fa-link"></i>
                <a href="#" id="courseLink" target="_blank" rel="noopener noreferrer"></a>
            </div>
        </section>

        <nav class="tabs" id="tabs" role="tablist" hidden>
            <button type="button" class="tab active" role="tab" aria-selected="true" data-tab="note">
                <i class="fa-solid fa-note-sticky"></i> Notes
            </button>
            <button type="button" class="tab" role="tab" aria-selected="false" data-tab="homework">
                <i class="fa-solid fa-clipboard-list"></i> Homework
            </button>
        </nav>

        <section class="entries" id="entriesSection" hidden>
            <div class="entries__head">
                <h2 id="entriesTitle">Course Notes</h2>
                <button type="button" class="btn btn--primary" id="btnAddEntry">
                    <i class="fa-solid fa-plus"></i> <span id="btnAddEntryLabel">Add Note</span>
                </button>
            </div>
            <div id="entriesList" class="entries__list"></div>
        </section>
    </main>

    <script>
        window.DETAIL_STUDY_LIST = { courseId: @json($courseId) };
    </script>
    <script src="{{ asset('js/study-modal.js') }}"></script>
    <script src="{{ asset('js/detail-study-list.js') }}"></script>
</body>
</html>
