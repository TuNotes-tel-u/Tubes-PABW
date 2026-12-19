<aside class="app-sidebar" aria-label="Navigasi utama">
    <div class="app-sidebar__brand">
        <a href="{{ route('dashboard') }}" class="app-sidebar__logo" aria-label="TuNotes - Home">
            <img src="{{ asset('images/Logo-Tunotes.png') }}" alt="TuNotes">
        </a>
    </div>

    <nav class="app-sidebar__nav">
        <ul class="app-sidebar__list">
            <li>
                <a href="{{ route('dashboard') }}" class="app-sidebar__link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <i class="ai-home-alt1" aria-hidden="true"></i>
                    <span>Home</span>
                </a>
            </li>
            <li>
                <a href="{{ route('notes.page') }}" class="app-sidebar__link {{ request()->routeIs('notes.page') || request()->routeIs('notes.category') || request()->routeIs('notes.edit') ? 'is-active' : '' }}">
                    <i class="ai-file" aria-hidden="true"></i>
                    <span>My Notes</span>
                </a>
            </li>
            <li>
                <a href="#" class="app-sidebar__link">
                    <i class="ai-heart" aria-hidden="true"></i>
                    <span>Favorit</span>
                </a>
            </li>
            <li>
                <a href="{{ route('notes.upload') }}" class="app-sidebar__link {{ request()->routeIs('notes.upload') ? 'is-active' : '' }}">
                    <i class="ai-cloud-upload" aria-hidden="true"></i>
                    <span>Upload Notes</span>
                </a>
            </li>
            <li>
                <a href="#" class="app-sidebar__link">
                    <i class="fi fi-rr-robot" aria-hidden="true"></i>
                    <span>Notes AI</span>
                </a>
            </li>
            <li>
                <a href="{{ route('readings.index') }}" class="app-sidebar__link {{ request()->routeIs('readings.index') ? 'is-active' : '' }}">
                    <i class="ai-folder" aria-hidden="true"></i>
                    <span>Notes Read</span>
                </a>
            </li>
            <li>
                <a href="{{ route('study-list.page') }}" class="app-sidebar__link {{ request()->routeIs('study-list.page') ? 'is-active' : '' }}">
                    <i class="ai-schedule" aria-hidden="true"></i>
                    <span>Study List</span>
                </a>
            </li>
            <li>
                <a href="#" class="app-sidebar__link">
                    <i class="ai-person" aria-hidden="true"></i>
                    <span>Profil</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="app-sidebar__footer">
        <a href="{{ route('logout') }}" class="app-sidebar__logout"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i class="ai-sign-out" aria-hidden="true"></i>
            <span>Logout</span>
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
    </div>
</aside>
