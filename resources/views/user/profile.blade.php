<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;600&display=swap" rel="stylesheet">
    <title>Grayscale - Start Bootstrap Theme</title>
    <link rel="icon" type="image/x-icon" href="front/favicon.ico" />
    <!-- Font Awesome icons (free version)-->
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <!-- Google fonts-->
    <link href="https://fonts.googleapis.com/css?family=Varela+Round" rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet" />
    <!-- Core theme CSS (includes Bootstrap)-->
    <link href="{{ asset('front/css/styles.css') }}" rel="stylesheet" />
    <link href="{{ asset('front/css/profile.css') }}" rel="stylesheet" />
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
                    <a href="{{'/profile'}}"><img
                            src="{{ asset('front/img/c6f3c04b-b7a6-4f74-a8bb-25d7f9c48fd4.jpg') }}" alt="profil" /></a>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Profile Content -->
    <div class="profile-page">
        <div class="content">
            <div class="content__cover">
                <img src="\front\img\45c90f42-3dd1-45cb-87f7-5705160a48f2.jpg" class="content__avatar"></img>
                <div class="content__bull"><span></span><span></span><span></span><span></span><span></span></div>
            </div>
            <button class="avatar-btn" type="button">change avatar</button>
            <br>
            <br>

            <br>
            <br>

            <!-- Loop through profiles -->
            @foreach ($profile as $profiles)
                <div class="info-user">
                    <div class="content__title">
                        <h5>Name : {{ $profiles->name }}</h5>
                    </div>
                    <div class="content__description">
                        <h5>Id : {{ $profiles->id }}</h5>
                        <br>
                        <h5>Email: {{ $profiles->email }}</h5>
                    </div>

                </div>

                <!-- Action Buttons -->
                <ul class="content__list">
                    <li><span>43</span>Photos uploaded</li>
                    <li><span>21</span>models</li>
                </ul>
                <ul class="content__list">
                    <li>

                        <a class="botn" href="{{ url('/user/filemanager') }}"><i class="fa fa-image"></i></a>

                    </li>
                    <li>

                        <a class="botn" href="{{ url('/') }}"><i class="fa fa-sign-out"></i></a>

                    </li>
                    <li>
                        <form action="{{ route('delete.profile', $profiles->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="on2()" class="btn btn-danger">Delete Account </button>
                        </form>
                    </li>
                </ul>
            @endforeach
        </div>
    </div>
    <div id="overlay2">
        <div id="over-content2">
            <img src="front\img\3024051 1.png" alt="" srcset="" />
            <p class="hed-text">are you sure you want to delete your profil</p>
            <p class="next-text">!if you press yes your profile will be deleted you can't use it again!</p>
            <button class="yes-b2">yes pleas!</button>
            <button class="no-b" onclick="off2()">no cancel</button>
        </div>
    </div>

    <!-- Bootstrap core JS-->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function on2() { document.getElementById("overlay2").style.display = "flex"; }
        function off2() { document.getElementById("overlay2").style.display = "none"; }
    </script>
</body>

</html>