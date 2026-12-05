<nav class="navbar1">
    <a class="navbar-brand" href="#page-top"><img class="imo" src="{{ asset('front/img/1.png') }}" alt="logo"></a>
    <div>
        <ul class="navbar-nav">
            <li class="nav-item1"><a class="nav-link" href="{{ url('/home') }}">Home</a></li>
            <li class="nav-item1"><a class="nav-link" href="{{ url('/profile') }}">Profile</a></li>
            <li class="nav-item1"><a class="nav-link" href="{{ route('filemanager.index') }}">File Manager</a></li>
            <li class="nav-item1">
                <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" class="butto">Sign Out</button>
                </form>
            </li>
            <li class="nav-item1">
                <a href="{{ url('/profile') }}">
                <img class="imo1" src="{{ asset('front/img/profile.jpg') }}" alt="profile"></a>
            </li>
        </ul>
    </div>
</nav>