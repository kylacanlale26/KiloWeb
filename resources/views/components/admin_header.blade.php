<header class="admin-header">
    <a class="admin-header__brand" href="{{ url('/admin/dashboard') }}">KiloWeb</a>

    <form class="admin-header__logout" method="POST" action="{{ url('/logout') }}">
        @csrf
        <button type="submit">Logout</button>
    </form>
</header>
