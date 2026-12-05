<html lang="en">

<head>
    <link href="https://fonts.googleapis.com/css?family=Varela+Round" rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet" />
    <link rel="icon" type="image/x-icon" href="front/favicon.ico" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" />
    <meta charset="UTF-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Public Images</title>
    <link href={{asset('front/css/gallery.css')}} rel="stylesheet" />
    <link href={{asset('front/css/st.css')}} rel="stylesheet" />
    <link href={{asset('front/css/styles.css')}} rel="stylesheet" />
    <link href={{asset('front/css/public.css')}} rel="stylesheet" />
    <link href={{asset('front/css/filemanager.css')}} rel="stylesheet" />
</head>

<body>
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
                            src="front/img/c6f3c04b-b7a6-4f74-a8bb-25d7f9c48fd4.jpg"
                            alt="profil" /></a>
                </div>
            </li>
        </ul>
    </nav>
    <!---->
    <br />
    <br />
    <br />
    <div style="
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 20px;
                align-items: start;
                overflow-y: scroll;
            ">

    @foreach($users as $user)
    <div class="con">
        <div class="user-avatar">
            <img src="front\img\c6f3c04b-b7a6-4f74-a8bb-25d7f9c48fd4.jpg" alt="" srcset="" />
            <p>{{ $user['username'] }}</p>
        </div>
        <div class="con-ele">
            @foreach($user['files'] as $file)
                <div class="image-prev">
                    <div class="layer1">
                        <img src="{{ asset('storage/' . $file->location) }}" />
                    </div>
                </div>
            @endforeach
        </div>
        <div class="buttons-down">
            @if($user['id'] !== auth()->user()->id)
                <p id="copy_to_filemanager" data-file-ids="{{ json_encode($user['files']->pluck('id')) }}">
                        copy to filemanager
                    <svg width="25" height="25" viewBox="0 0 45 45" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12.375 21.3695C12.375 16.2582 12.375 13.7026 13.9556 12.1145C15.5381 10.5264 18.0825 10.5264 23.175 10.5264H28.575C33.6656 10.5264 36.2119 10.5264 37.7925 12.1145C39.375 13.7026 39.375 16.2582 39.375 21.3695V30.407C39.375 35.5182 39.375 38.0739 37.7925 39.662C36.2119 41.2501 33.6656 41.2501 28.575 41.2501H23.175C18.0825 41.2501 15.5381 41.2501 13.9556 39.662C12.3731 38.0739 12.375 35.5182 12.375 30.407V21.3695Z" fill="#0084A9" />
                        <path opacity="0.5" d="M7.8225 5.9475C5.625 8.14313 5.625 11.6794 5.625 18.75V22.5C5.625 29.5706 5.625 33.1069 7.8225 35.3025C8.97937 36.4612 10.5094 37.0087 12.735 37.2675C12.375 35.6925 12.375 33.525 12.375 30.405V21.3694C12.375 16.2581 12.375 13.7025 13.9556 12.1144C15.5381 10.5262 18.0825 10.5262 23.175 10.5262H28.575C31.6725 10.5262 33.825 10.5262 35.3962 10.8825C35.1375 8.64563 34.59 7.11 33.4275 5.9475C31.2319 3.75 27.6956 3.75 20.625 3.75C13.5544 3.75 10.0181 3.75 7.8225 5.9475Z" fill="#0084A9" />
                    </svg>
                </p>
            @endif
            <p id='download' data-file-ids="{{ json_encode($user['files']->pluck('id')) }}">
                Download all
                <svg width="30" height="30" viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M10.4165 33.8542C10.8309 33.8542 11.2283 34.0189 11.5214 34.3119C11.8144 34.6049 11.979 35.0023 11.979 35.4167V39.5834C11.979 39.8709 12.2123 40.1042 12.4998 40.1042H37.4998C37.6379 40.1042 37.7704 40.0494 37.8681 39.9517C37.9658 39.854 38.0206 39.7215 38.0206 39.5834V35.4167C38.0206 35.0023 38.1853 34.6049 38.4783 34.3119C38.7713 34.0189 39.1687 33.8542 39.5831 33.8542C39.9975 33.8542 40.395 34.0189 40.688 34.3119C40.981 34.6049 41.1456 35.0023 41.1456 35.4167V39.5834C41.1456 40.5503 40.7615 41.4777 40.0778 42.1614C39.3941 42.8451 38.4667 43.2292 37.4998 43.2292H12.4998C11.5329 43.2292 10.6056 42.8451 9.92184 42.1614C9.23812 41.4777 8.854 40.5503 8.854 39.5834V35.4167C8.854 35.0023 9.01862 34.6049 9.31165 34.3119C9.60467 34.0189 10.0021 33.8542 10.4165 33.8542Z" fill="#0084A9" />
                    <path d="M22.371 7.81251C21.8537 7.81169 21.355 8.00527 20.9737 8.35488C20.5925 8.70449 20.3565 9.18459 20.3126 9.70001C19.9947 13.351 19.9377 17.0201 20.1418 20.6792C19.6279 20.707 19.114 20.7396 18.6001 20.7771L15.4959 21.0042C15.2226 21.0242 14.9591 21.1149 14.7312 21.2673C14.5034 21.4197 14.319 21.6287 14.1962 21.8737C14.0734 22.1188 14.0162 22.3915 14.0304 22.6653C14.0446 22.939 14.1297 23.2044 14.2772 23.4354C16.4913 26.8968 19.3416 29.9069 22.6772 32.3063L23.921 33.2C24.2357 33.4253 24.6131 33.5464 25.0001 33.5464C25.3872 33.5464 25.7645 33.4253 26.0793 33.2L27.323 32.3063C30.6586 29.9069 33.509 26.8968 35.723 23.4354C35.8706 23.2044 35.9556 22.939 35.9698 22.6653C35.984 22.3915 35.9269 22.1188 35.804 21.8737C35.6812 21.6287 35.4968 21.4197 35.269 21.2673C35.0412 21.1149 34.7777 21.0242 34.5043 21.0042L31.4001 20.7771C30.8865 20.7399 30.3726 20.7073 29.8585 20.6792C30.0633 17.0201 30.0069 13.3511 29.6897 9.70001C29.6458 9.18424 29.4095 8.70383 29.0278 8.35417C28.6461 8.00451 28.1469 7.81116 27.6293 7.81251H22.371Z" fill="#0084A9" />
                </svg>
            </p>
            <p onclick="on4()">
                view all
                <svg width="50" height="50" viewBox="0 0 84 84" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M30.9637 29.008L54.4308 29.008L54.4308 52.4751M52.8012 30.6376L29.0081 54.4307" stroke="#0084A9" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </p>
        </div>
    </div>
    @endforeach
    <div id="overlay4">
        <div id="over-content4">
            <svg style="float: right; margin: 20px" onclick="off4()" width="30" height="30" viewBox="0 0 35 35"
                fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                    d="M4.375 24.4125L11.3167 17.5L4.375 10.5875L10.5875 4.375L17.5 11.3167L24.4125 4.375L30.625 10.5875L23.6833 17.5L30.625 24.4125L24.4125 30.625L17.5 23.6833L10.5875 30.625L4.375 24.4125ZM17.5 19.5563L24.4125 26.4833L26.4833 24.4125L19.5563 17.5L26.4833 10.5875L24.4125 8.51667L17.5 15.4438L10.5875 8.51667L8.51667 10.5875L15.4438 17.5L8.51667 24.4125L10.5875 26.4833L17.5 19.5563Z"
                    fill="black" />
            </svg>
            <div class="search">
                <div class="group">
                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
                        <g>
                            <path
                                d="M21.53 20.47l-3.66-3.66C19.195 15.24 20 13.214 20 11c0-4.97-4.03-9-9-9s-9 4.03-9 9 4.03 9 9 9c2.215 0 4.24-.804 5.808-2.13l3.66 3.66c.147.146.34.22.53.22s.385-.073.53-.22c.295-.293.295-.767.002-1.06zM3.5 11c0-4.135 3.365-7.5 7.5-7.5s7.5 3.365 7.5 7.5-3.365 7.5-7.5 7.5-7.5-3.365-7.5-7.5z">
                            </path>
                        </g>
                    </svg>
                    <input placeholder="Search" type="search" class="input" />
                </div>
            </div>
            <hr class="line" />
            <form action="">
                <div class="ele">
                    <p id="sel" onclick="toggleSelectAll()">select all</p>
                </div>
                <div class="files2">
                    <div class="folders">
                        <div class="image-prev">
                            <div class="selection-box">
                                <input type="checkbox" class="file-checkbox" />
                            </div>
                            <div class="layer1">
                                <img src="front\img\Group 7.png" alt="" />
                            </div>
                        </div>
                    </div>
                    <div class="tooltip-container float" onclick="document.forms[0].submit()">
                        <div class="button-content2">
                            <svg width="100" height="100" viewBox="0 0 50 50" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                    d="M10.4165 33.8542C10.8309 33.8542 11.2283 34.0189 11.5214 34.3119C11.8144 34.6049 11.979 35.0023 11.979 35.4167V39.5834C11.979 39.8709 12.2123 40.1042 12.4998 40.1042H37.4998C37.6379 40.1042 37.7704 40.0494 37.8681 39.9517C37.9658 39.854 38.0206 39.7215 38.0206 39.5834V35.4167C38.0206 35.0023 38.1853 34.6049 38.4783 34.3119C38.7713 34.0189 39.1687 33.8542 39.5831 33.8542C39.9975 33.8542 40.395 34.0189 40.688 34.3119C40.981 34.6049 41.1456 35.0023 41.1456 35.4167V39.5834C41.1456 40.5503 40.7615 41.4777 40.0778 42.1614C39.3941 42.8451 38.4667 43.2292 37.4998 43.2292H12.4998C11.5329 43.2292 10.6056 42.8451 9.92184 42.1614C9.23812 41.4777 8.854 40.5503 8.854 39.5834V35.4167C8.854 35.0023 9.01862 34.6049 9.31165 34.3119C9.60467 34.0189 10.0021 33.8542 10.4165 33.8542Z"
                                    fill="white" />
                                <path
                                    d="M22.371 7.81251C21.8537 7.81169 21.355 8.00527 20.9737 8.35488C20.5925 8.70449 20.3565 9.18459 20.3126 9.70001C19.9947 13.351 19.9377 17.0201 20.1418 20.6792C19.6279 20.707 19.114 20.7396 18.6001 20.7771L15.4959 21.0042C15.2226 21.0242 14.9591 21.1149 14.7312 21.2673C14.5034 21.4197 14.319 21.6287 14.1962 21.8737C14.0734 22.1188 14.0162 22.3915 14.0304 22.6653C14.0446 22.939 14.1297 23.2044 14.2772 23.4354C16.4913 26.8968 19.3416 29.9069 22.6772 32.3063L23.921 33.2C24.2357 33.4253 24.6131 33.5464 25.0001 33.5464C25.3872 33.5464 25.7645 33.4253 26.0793 33.2L27.323 32.3063C30.6586 29.9069 33.509 26.8968 35.723 23.4354C35.8706 23.2044 35.9556 22.939 35.9698 22.6653C35.984 22.3915 35.9269 22.1188 35.804 21.8737C35.6812 21.6287 35.4968 21.4197 35.269 21.2673C35.0412 21.1149 34.7777 21.0242 34.5043 21.0042L31.4001 20.7771C30.8865 20.7399 30.3726 20.7073 29.8585 20.6792C30.0633 17.0201 30.0069 13.3511 29.6897 9.70001C29.6458 9.18424 29.4095 8.70383 29.0278 8.35417C28.6461 8.00451 28.1469 7.81116 27.6293 7.81251H22.371Z"
                                    fill="white" />
                            </svg>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.startbootstrap.com/sb-forms-latest.js"></script>
    <script src={{asset('front/js/public.js')}}></script>
</body>

</html>