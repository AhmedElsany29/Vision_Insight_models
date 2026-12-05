<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>vision ai insigt</title>
    <link rel="icon" type="image/x-icon" href="{{asset('favicon.ico')}}" />
    <!-- Font Awesome icons (free version)-->
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <!-- Google fonts-->
    <link href="        https://fonts.googleapis.com/css?family=Varela+Round" rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet" />
    @yield('css')
    <!-- Core theme CSS (includes Bootstrap)-->
    <link href="{{asset('front/css/styles.css')}}" rel="stylesheet" />
</head>

<body id="page-top">
    <!-- Navigation-->
    <nav>
        <img src="{{asset('front')}}/img/logo5.png" alt="logo">
        <ul>
            <li></li>
            <li><a href="{{ url('/user/filemanager') }}">File Manager</a></li>
            <li><a href="{{'/visionai'}}">VisionAi </a></li>
            <li><a href="{{'/public'}}">Public</a></li>

        </ul>
        <ul>
            <li>
                <div class="im">
                    <a href="{{'/profile'}}"><img src="{{ asset('front/img/c6f3c04b-b7a6-4f74-a8bb-25d7f9c48fd4.jpg') }}"
                            alt="profil" /></a>
                </div>
            </li>
        </ul>
    </nav>






    <!-- Masthead-->
    <header class="masthead masth">
        <br> <br> <br>
        <div class="text-center fleo ">
            <h1 class="p-text mx-auto my-0 text-uppercase">VISIONAI INSIGHT</h1>
            <br>
            <h2 class="col ">Use AI On Your Image</h2>
            <br>
            <a class="btn2" href="#projects">Get Started</a>
        </div>
    </header>
    @yield('content')
    <!-- Footer-->
    <footer class="footer pb-3 bg-black small text-center1 text-white-50">
        <div class="container px-4 px-lg-5">Copyright &copy; infinity</div>
    </footer>
    <!-- Bootstrap core JS-->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Core theme JS-->
    <script src="{{asset('front')}}/js/scripts.js"></script>
    <!-- * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *-->
    <!-- * *                               SB Forms JS                               * *-->
    <!-- * * Activate your form at https://startbootstrap.com/solution/contact-forms * *-->
    <!-- * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *-->
    <script src="https://cdn.startbootstrap.com/sb-forms-latest.js"></script>
    @yield('css')
</body>

</html>