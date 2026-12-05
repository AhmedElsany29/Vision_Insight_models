<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="" />
    <meta name="author" content="" />
    <title>Grayscale - Start Bootstrap Theme</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Varela+Round" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Trirong">
    <link href="{{ asset('front/css/upload.css') }}" rel="stylesheet" />
    <link href="{{ asset('front/css/styles.css') }}" rel="stylesheet" />
    <link href="{{ asset('front/css/profile.css') }}" rel="stylesheet" />
</head>
<body class="background">
    <!-- Navigation-->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top" id="">
        <div class="container px-4 px-lg-5">
            <a class="navbar-brand" href="#">
                <img class="imo" src="{{ asset('front/img/1.png') }}" alt="logo">
            </a>
            <button class="navbar-toggler navbar-toggler-right" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation">
                Menu
                <i class="fas fa-bars"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ url('/home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/profile') }}">Profile</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/gallery') }}">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/') }}">Sign Out</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <!-- Main Content -->
    <br><br><br>
    <div class="wrapper1">
        <div class="container1">
            <h1>Upload a file</h1>
            <div class="container1">
                <div class="col-md-4"></div>
                <div class="col-md-4">
                    <form id="form" action="{{ url('/uploads') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <label for="files" class="button-17">Choose image</label>
                        <input type="file" id="files" name="img" multiple="multiple" />
                        <br><br>
                        <p>
                            <input type="submit" value="Upload" class="button-17" />
                        </p>
                    </form>

                    <!-- Display predictions -->
                    @if(session('predictions'))
                        <div class="predictions">
                            <h2>Predictions:</h2>
                            <ul>
                                @foreach(session('predictions') as $prediction)
                                    <li>{{ $prediction }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p>No predictions available.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <!-- Scripts -->
    <script src="{{ asset('front/js/upload.js') }}"></script>
    <script src="{{ asset('front/js/scripts.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.startbootstrap.com/sb-forms-latest.js"></script>
</body>
</html>