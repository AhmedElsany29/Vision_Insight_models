<!DOCTYPE html>
<html lang="en">

<head>
  <link href="https://fonts.googleapis.com/css?family=Varela+Round" rel="stylesheet" />
  <link
    href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
    rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet" />
  <link rel="icon" type="image/x-icon" href={{asset("favicon.ico")}} />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" />
  <meta charset="UTF-8" />
  <title>File manager</title>
  <link href={{asset('front/css/st.css')}} rel="stylesheet" />
  <link rel="stylesheet" href="{{asset('front/css/filemanager.css')}}">
  <link rel="stylesheet" href="{{asset('front/css/gallery.css')}}">
  <link rel="stylesheet" href="{{asset('front/css/styles.css')}}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body id="page-top">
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
  <!---->

  <br />
  <br />
  <br />
  <div class="search">
    <div class="group">
      <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
        <g>
          <path
            d="M21.53 20.47l-3.66-3.66C19.195 15.24 20 13.214 20 11c0-4.97-4.03-9-9-9s-9 4.03-9 9 4.03 9 9 9c2.215 0 4.24-.804 5.808-2.13l3.66 3.66c.147.146.34.22.53.22s.385-.073.53-.22c.295-.293.295-.767.002-1.06zM3.5 11c0-4.135 3.365-7.5 7.5-7.5s7.5 3.365 7.5 7.5-3.365 7.5-7.5 7.5-7.5-3.365-7.5-7.5z">
          </path>
        </g>
      </svg>
      <input id="searchInput" value="{{$searchQuery}}" placeholder="Search" type="search" class="input" />
      <button class="ser-b" onclick="searchFiles()">Search</button>
      </form>
    </div>
  </div>
  <hr class="line" />
  <div class="ele">
    <div class="drop-sort tooltip">
      <p>
        sort by
        <span>
          <svg width="47" height="46" viewBox="7 3 50 38" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M23.6 23.3297L29.0203 17.9074L31.7324 20.6176L23.6 28.75L15.4676 20.6176L18.1797 17.9074L23.6 23.3297Z"
              fill="white" />
          </svg>
        </span>
      </p>
      <span class="tooltipsort">
        <ul>
          <li>sort by date</li>
          <li>sort by category</li>
          <li>sort by alphpit</li>
        </ul>
      </span>
    </div>

    <p id="sel">select</p>

    <svg class="dlete" onclick="on2()" width="34" height="34" viewBox="0 0 34 34" fill="none"
      xmlns="http://www.w3.org/2000/svg">
      <path
        d="M28.3333 7.08325C28.7091 7.08325 29.0694 7.23251 29.3351 7.49818C29.6007 7.76386 29.75 8.1242 29.75 8.49992C29.75 8.87564 29.6007 9.23598 29.3351 9.50165C29.0694 9.76733 28.7091 9.91658 28.3333 9.91658H26.9167L26.9124 10.0172L25.5907 28.5344C25.5398 29.2492 25.2199 29.9182 24.6955 30.4066C24.1711 30.8951 23.4811 31.1666 22.7644 31.1666H11.2342C10.5175 31.1666 9.82751 30.8951 9.30309 30.4066C8.77866 29.9182 8.4588 29.2492 8.40792 28.5344L7.08617 10.0186L7.08333 9.91658H5.66667C5.29094 9.91658 4.93061 9.76733 4.66493 9.50165C4.39926 9.23598 4.25 8.87564 4.25 8.49992C4.25 8.1242 4.39926 7.76386 4.66493 7.49818C4.93061 7.23251 5.29094 7.08325 5.66667 7.08325H28.3333ZM19.8333 2.83325C20.2091 2.83325 20.5694 2.98251 20.8351 3.24818C21.1007 3.51386 21.25 3.8742 21.25 4.24992C21.25 4.62564 21.1007 4.98598 20.8351 5.25165C20.5694 5.51733 20.2091 5.66659 19.8333 5.66659H14.1667C13.7909 5.66659 13.4306 5.51733 13.1649 5.25165C12.8993 4.98598 12.75 4.62564 12.75 4.24992C12.75 3.8742 12.8993 3.51386 13.1649 3.24818C13.4306 2.98251 13.7909 2.83325 14.1667 2.83325H19.8333Z"
        fill="white" />
    </svg>

    <svg class="share" onclick="on3()" width="34" height="34" viewBox="0 0 34 34" fill="none"
      xmlns="http://www.w3.org/2000/svg">
      <path
        d="M29.75 16.9999L19.8333 7.08325V12.7499C9.91667 14.1666 5.66667 21.2499 4.25 28.3333C7.79167 23.3749 12.75 21.1083 19.8333 21.1083V26.9166L29.75 16.9999Z"
        fill="white" />
    </svg>
    <svg class="close" width="30" height="30" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path
        d="M7.62503 7.62503C8.09385 7.15635 8.72962 6.89307 9.39253 6.89307C10.0554 6.89307 10.6912 7.15635 11.16 7.62503L20 16.465L28.84 7.62503C29.3115 7.16964 29.943 6.91765 30.5985 6.92335C31.254 6.92904 31.8811 7.19197 32.3446 7.65549C32.8081 8.11901 33.071 8.74604 33.0767 9.40153C33.0824 10.057 32.8304 10.6885 32.375 11.16L23.535 20L32.375 28.84C32.8304 29.3115 33.0824 29.943 33.0767 30.5985C33.071 31.254 32.8081 31.8811 32.3446 32.3446C31.8811 32.8081 31.254 33.071 30.5985 33.0767C29.943 33.0824 29.3115 32.8304 28.84 32.375L20 23.535L11.16 32.375C10.6885 32.8304 10.057 33.0824 9.40153 33.0767C8.74604 33.071 8.11901 32.8081 7.65549 32.3446C7.19197 31.8811 6.92904 31.254 6.92335 30.5985C6.91765 29.943 7.16964 29.3115 7.62503 28.84L16.465 20L7.62503 11.16C7.15635 10.6912 6.89307 10.0554 6.89307 9.39253C6.89307 8.72962 7.15635 8.09385 7.62503 7.62503Z"
        fill="white" />
    </svg>
  </div>
  
  <div>
    @if ($currentPath && $currentPath != '/')
    <button id="back">Back</button>
    @endif
  </div>

  <div class="files">
    <div class="folders">
      @foreach ($folders as $folder)
      <div data-id="{{$folder->id}}" data-url="{{$folder->path}}" class="folder-prev">
        <div class="selection-box">
          <input type="checkbox" class="file-checkbox" />
        </div>
        <svg width="111" height="89" viewBox="0 0 111 89" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M9.5 0C7.88163 0 6.56934 1.31229 6.56934 2.93066V81.0693C6.56934 82.6877 7.88163 84 9.5 84H100.766C102.384 84 103.696 82.6877 103.696 81.0693V17.2715C103.696 15.6532 102.384 14.3418 100.766 14.3418H47.0645L42.7158 1.95898C42.3035 0.785439 41.1951 0 39.9512 0H9.5Z"
            fill="url(#paint0_linear_187_100)" />
          <g filter="url(#filter0_d_187_100)">
            <path
              d="M4.11771 20.6046C4.05345 18.9431 5.38306 17.561 7.04584 17.561H103.342C105.007 17.561 106.338 18.9466 106.27 20.6103L103.81 81.1886C103.747 82.7594 102.455 84 100.882 84H9.38867C7.81436 84 6.52138 82.7561 6.46054 81.183L4.11771 20.6046Z"
              fill="url(#paint1_linear_187_100)" />
          </g>
          <defs>
            <filter id="filter0_d_187_100" x="0.0912962" y="14.3419" width="110.206" height="74.4868"
              filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
              <feFlood flood-opacity="0" result="BackgroundImageFix" />
              <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0"
                result="hardAlpha" />
              <feOffset dy="0.804788" />
              <feGaussianBlur stdDeviation="2.01197" />
              <feComposite in2="hardAlpha" operator="out" />
              <feColorMatrix type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0" />
              <feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow_187_100" />
              <feBlend mode="normal" in="SourceGraphic" in2="effect1_dropShadow_187_100" result="shape" />
            </filter>
            <linearGradient id="paint0_linear_187_100" x1="55.1329" y1="0" x2="55.1329" y2="84"
              gradientUnits="userSpaceOnUse">
              <stop stop-color="#6FD6F3" />
              <stop offset="1" stop-color="#303030" />
            </linearGradient>
            <linearGradient id="paint1_linear_187_100" x1="55.1971" y1="17.561" x2="55.1971" y2="84"
              gradientUnits="userSpaceOnUse">
              <stop stop-color="#49D1F7" />
              <stop offset="1" stop-color="#303030" />
            </linearGradient>
          </defs>
        </svg>
        <div style="display: flex; flex-direction: row">
          <p>{{$folder->name}}</p>
        </div>
      </div>
      @endforeach
      @foreach ($files as $file)
      <div data-id="{{$file->id}}" class="image-prev tooltip">
        <div class="selection-box">
          <input type="checkbox" class="file-checkbox" />
        </div>
        <div class="layer1"><img src="{{asset($file->location)}}" alt="" /></div>
        <span class="tooltiptext">{{$file->name}}</span>
        <!-- <div class="layer2">hi</div> -->
      </div>
      @endforeach
    </div>
  </div>

  <div id="overlay">
    <div id="over-content">
      <form class="contain upload" method="POST" action="{{route('filemanager.store')}}" enctype="multipart/form-data">
        @method('POST')
        @csrf
        <div id="drop-area">
          <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 24 24">
            <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
              <path fill="currentColor" fill-opacity="0" stroke-dasharray="20" stroke-dashoffset="20"
                d="M12 15h2v-6h2.5l-4.5 -4.5M12 15h-2v-6h-2.5l4.5 -4.5">
                <animate attributeName="d" begin="0.5s" dur="1.5s" repeatCount="indefinite"
                  values="M12 15h2v-6h2.5l-4.5 -4.5M12 15h-2v-6h-2.5l4.5 -4.5;M12 15h2v-3h2.5l-4.5 -4.5M12 15h-2v-3h-2.5l4.5 -4.5;M12 15h2v-6h2.5l-4.5 -4.5M12 15h-2v-6h-2.5l4.5 -4.5" />
                <animate fill="freeze" attributeName="fill-opacity" begin="0.7s" dur="0.5s" values="0;1" />
                <animate fill="freeze" attributeName="stroke-dashoffset" dur="0.4s" values="20;0" />
              </path>
              <path stroke-dasharray="14" stroke-dashoffset="14" d="M6 19h12">
                <animate fill="freeze" attributeName="stroke-dashoffset" begin="0.5s" dur="0.2s" values="14;0" />
              </path>
            </g>
          </svg>
          <p>drop here</p>
          <input type="file" id="fileInput" multiple />
          <input style="display: none" name="path" value="{{$currentPath}}" />
          <div style="display: none" id="hidden-inputs"></div>
        </div>
        <ul id="file-list"></ul>
        <p class="link-text">or paste link</p>
        <input type="text" placeholder="enter your URL" />
        <div class="buttons">
          <button type="submit">Done</button>
          <button onclick="off()" type="reset">Cancel</button>
        </div>
      </form>
    </div>
  </div>


  <div id="overlay1">
    <div id="over-content1">
      <svg style="float: right; margin: 20px" onclick="off1()" width="30" height="30" viewBox="0 0 35 35" fill="none"
        xmlns="http://www.w3.org/2000/svg">
        <path
          d="M4.375 24.4125L11.3167 17.5L4.375 10.5875L10.5875 4.375L17.5 11.3167L24.4125 4.375L30.625 10.5875L23.6833 17.5L30.625 24.4125L24.4125 30.625L17.5 23.6833L10.5875 30.625L4.375 24.4125ZM17.5 19.5563L24.4125 26.4833L26.4833 24.4125L19.5563 17.5L26.4833 10.5875L24.4125 8.51667L17.5 15.4438L10.5875 8.51667L8.51667 10.5875L15.4438 17.5L8.51667 24.4125L10.5875 26.4833L17.5 19.5563Z"
          fill="black" />
      </svg>

      <form class="new-folder" method="POST" action="{{route('filemanager.create_folder')}}">
        @method('POST')
        @csrf
        <p>create file</p>
        <svg style="display: none" class="pink-f" width="116" height="91" viewBox="0 0 116 91" fill="none"
          xmlns="http://www.w3.org/2000/svg">
          <path
            d="M14.4067 0C11.7353 0 9.56903 2.16553 9.56885 4.83691V79.1621C9.56885 81.8336 11.7352 84 14.4067 84H101.855C104.526 83.9998 106.692 81.8335 106.692 79.1621V19.1787C106.692 16.5073 104.526 14.342 101.855 14.3418H50.062L46.1626 3.23438C45.4821 1.29671 43.6518 0 41.5981 0H14.4067Z"
            fill="url(#paint0_linear_187_106)" />
          <g filter="url(#filter0_d_187_106)">
            <path
              d="M7.1943 22.5852C7.08823 19.8424 9.28308 17.561 12.0279 17.561H104.352C107.101 17.561 109.297 19.8483 109.186 22.5946L106.881 79.3588C106.775 81.9519 104.643 83.9998 102.047 83.9998H14.2232C11.6244 83.9998 9.48997 81.9464 9.38954 79.3495L7.1943 22.5852Z"
              fill="url(#paint1_linear_187_106)" />
          </g>
          <defs>
            <filter id="filter0_d_187_106" x="0.547885" y="10.9185" width="115.284" height="79.7238"
              filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
              <feFlood flood-opacity="0" result="BackgroundImageFix" />
              <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0"
                result="hardAlpha" />
              <feOffset />
              <feGaussianBlur stdDeviation="3.32127" />
              <feComposite in2="hardAlpha" operator="out" />
              <feColorMatrix type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0" />
              <feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow_187_106" />
              <feBlend mode="normal" in="SourceGraphic" in2="effect1_dropShadow_187_106" result="shape" />
            </filter>
            <linearGradient id="paint0_linear_187_106" x1="58.1305" y1="0" x2="58.1305" y2="84"
              gradientUnits="userSpaceOnUse">
              <stop stop-color="#E587D1" />
              <stop offset="1" stop-color="#303030" />
            </linearGradient>
            <linearGradient id="paint1_linear_187_106" x1="58.195" y1="17.561" x2="58.195" y2="83.9998"
              gradientUnits="userSpaceOnUse">
              <stop offset="0.269231" stop-color="#DE6FC6" />
              <stop offset="1" stop-color="#393939" />
            </linearGradient>
          </defs>
        </svg>

        <svg class="blue-f" width="111" height="89" viewBox="0 0 111 89" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M9.5 0C7.88163 0 6.56934 1.31229 6.56934 2.93066V81.0693C6.56934 82.6877 7.88163 84 9.5 84H100.766C102.384 84 103.696 82.6877 103.696 81.0693V17.2715C103.696 15.6532 102.384 14.3418 100.766 14.3418H47.0645L42.7158 1.95898C42.3035 0.785439 41.1951 0 39.9512 0H9.5Z"
            fill="url(#paint0_linear_187_100)" />
          <g filter="url(#filter0_d_187_100)">
            <path
              d="M4.11771 20.6046C4.05345 18.9431 5.38306 17.561 7.04584 17.561H103.342C105.007 17.561 106.338 18.9466 106.27 20.6103L103.81 81.1886C103.747 82.7594 102.455 84 100.882 84H9.38867C7.81436 84 6.52138 82.7561 6.46054 81.183L4.11771 20.6046Z"
              fill="url(#paint1_linear_187_100)" />
          </g>
          <defs>
            <filter id="filter0_d_187_100" x="0.0912962" y="14.3419" width="110.206" height="74.4868"
              filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
              <feFlood flood-opacity="0" result="BackgroundImageFix" />
              <feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0"
                result="hardAlpha" />
              <feOffset dy="0.804788" />
              <feGaussianBlur stdDeviation="2.01197" />
              <feComposite in2="hardAlpha" operator="out" />
              <feColorMatrix type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0" />
              <feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow_187_100" />
              <feBlend mode="normal" in="SourceGraphic" in2="effect1_dropShadow_187_100" result="shape" />
            </filter>
            <linearGradient id="paint0_linear_187_100" x1="55.1329" y1="0" x2="55.1329" y2="84"
              gradientUnits="userSpaceOnUse">
              <stop stop-color="#6FD6F3" />
              <stop offset="1" stop-color="#303030" />
            </linearGradient>
            <linearGradient id="paint1_linear_187_100" x1="55.1971" y1="17.561" x2="55.1971" y2="84"
              gradientUnits="userSpaceOnUse">
              <stop stop-color="#49D1F7" />
              <stop offset="1" stop-color="#303030" />
            </linearGradient>
          </defs>
        </svg>

        <div class="f-colors">
          <div class="blue"></div>
          <div class="pink"></div>
        </div>
        <input type="text" name="name" placeholder="enter folder name" required />
        <input style="display: none;" type="text" name="path" value="{{$currentPath}}" />
        <button type="submit">create</button>
      </form>
    </div>
  </div>

  <!-- From Uiverse.io by Mohammad-Rahme-576 -->
  <div class="tooltip-container float">
    <div class="button-content">
      <svg width="50" height="50" viewBox="0 0 50 50" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path
          d="M21.875 41.6668C21.875 42.4956 22.2043 43.2905 22.7903 43.8765C23.3764 44.4626 24.1712 44.7918 25 44.7918C25.8288 44.7918 26.6237 44.4626 27.2097 43.8765C27.7958 43.2905 28.125 42.4956 28.125 41.6668V28.1252H41.6667C42.4955 28.1252 43.2904 27.7959 43.8764 27.2099C44.4625 26.6238 44.7917 25.829 44.7917 25.0002C44.7917 24.1714 44.4625 23.3765 43.8764 22.7905C43.2904 22.2044 42.4955 21.8752 41.6667 21.8752H28.125V8.3335C28.125 7.50469 27.7958 6.70984 27.2097 6.12379C26.6237 5.53774 25.8288 5.2085 25 5.2085C24.1712 5.2085 23.3764 5.53774 22.7903 6.12379C22.2043 6.70984 21.875 7.50469 21.875 8.3335V21.8752H8.33337C7.50457 21.8752 6.70972 22.2044 6.12367 22.7905C5.53761 23.3765 5.20837 24.1714 5.20837 25.0002C5.20837 25.829 5.53761 26.6238 6.12367 27.2099C6.70972 27.7959 7.50457 28.1252 8.33337 28.1252H21.875V41.6668Z"
          fill="white" />
      </svg>
    </div>
    <div class="tooltip-content">
      <div class="social-icons">
        <a href="#" onclick="on1()" class="social-icon facebook">
          <svg width="35" height="35" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path fill-rule="evenodd" clip-rule="evenodd"
              d="M2.5875 6.5725C2.5 7.0325 2.5 7.585 2.5 8.6875V17.5C2.5 22.2137 2.5 24.5712 3.965 26.035C5.43 27.4987 7.78625 27.5 12.5 27.5H17.5C22.2137 27.5 24.5712 27.5 26.035 26.035C27.4987 24.57 27.5 22.2137 27.5 17.5V14.7475C27.5 11.4575 27.5 9.81125 26.5375 8.7425C26.4492 8.64387 26.3557 8.54999 26.2575 8.46125C25.1887 7.5 23.5425 7.5 20.2525 7.5H19.785C18.3437 7.5 17.6225 7.5 16.95 7.30875C16.581 7.20326 16.2253 7.05562 15.89 6.86875C15.28 6.53 14.77 6.01875 13.75 5L13.0625 4.3125C12.72 3.97 12.55 3.8 12.37 3.65C11.5958 3.0083 10.6462 2.61493 9.645 2.52125C9.4125 2.5 9.17 2.5 8.6875 2.5C7.58375 2.5 7.0325 2.5 6.5725 2.5875C5.5848 2.77403 4.67625 3.25392 3.96538 3.96456C3.25452 4.67521 2.77434 5.58486 2.5875 6.5725ZM15.3125 12.5C15.3125 12.2514 15.4113 12.0129 15.5871 11.8371C15.7629 11.6613 16.0014 11.5625 16.25 11.5625H22.5C22.7486 11.5625 22.9871 11.6613 23.1629 11.8371C23.3387 12.0129 23.4375 12.2514 23.4375 12.5C23.4375 12.7486 23.3387 12.9871 23.1629 13.1629C22.9871 13.3387 22.7486 13.4375 22.5 13.4375H16.25C16.0014 13.4375 15.7629 13.3387 15.5871 13.1629C15.4113 12.9871 15.3125 12.7486 15.3125 12.5Z"
              fill="white" />
          </svg>
        </a>
        <a href="#" onclick="on()" class="social-icon linkedin">
          <svg width="29" height="29" viewBox="0 0 29 29" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M7.57288 8.66667C7.57288 8.1832 7.76493 7.71953 8.1068 7.37767C8.44866 7.03581 8.91233 6.84375 9.39579 6.84375C9.87926 6.84375 10.3429 7.03581 10.6848 7.37767C11.0267 7.71953 11.2187 8.1832 11.2187 8.66667C11.2187 9.15013 11.0267 9.6138 10.6848 9.95566C10.3429 10.2975 9.87926 10.4896 9.39579 10.4896C8.91233 10.4896 8.44866 10.2975 8.1068 9.95566C7.76493 9.6138 7.57288 9.15013 7.57288 8.66667Z"
              fill="white" />
            <path
              d="M10.6602 0.28125H18.3398C19.9323 0.28125 21.1952 0.28125 22.2117 0.364375C23.2529 0.448958 24.1323 0.626875 24.9373 1.03521C26.2405 1.69998 27.2998 2.7603 27.9633 4.06417C28.3731 4.86625 28.551 5.74708 28.6356 6.78833C28.7188 7.80479 28.7188 9.06771 28.7188 10.6602V18.3398C28.7188 19.9323 28.7188 21.1952 28.6356 22.2117C28.551 23.2529 28.3731 24.1323 27.9648 24.9373C27.3004 26.2403 26.2406 27.2996 24.9373 27.9633C24.1323 28.3731 23.2529 28.551 22.2117 28.6356C21.1952 28.7188 19.9323 28.7188 18.3398 28.7188H10.6602C9.06771 28.7188 7.80479 28.7188 6.78833 28.6356C5.74708 28.551 4.86771 28.3731 4.06417 27.9648C2.76062 27.3006 1.70081 26.2408 1.03667 24.9373C0.626875 24.1323 0.448958 23.2529 0.365833 22.2117C0.28125 21.1952 0.28125 19.9323 0.28125 18.3398V10.6602C0.28125 9.06771 0.28125 7.80479 0.364375 6.78833C0.448958 5.74708 0.626875 4.86771 1.03521 4.06417C1.69973 2.7604 2.76008 1.70056 4.06417 1.03667C4.86625 0.626875 5.74708 0.448958 6.78833 0.364375C7.80479 0.28125 9.06771 0.28125 10.6602 0.28125ZM2.46875 17.0565V18.2917C2.46875 19.944 2.46875 21.1165 2.54458 22.0338C2.6175 22.9379 2.75896 23.4994 2.985 23.9442C3.43936 24.8357 4.16425 25.5606 5.05583 26.015C5.50063 26.241 6.06208 26.381 6.96625 26.4554C7.53354 26.5021 8.19854 26.5196 9.01375 26.5269C8.94667 24.4969 9.25729 22.5748 9.87854 20.8102C8.24521 18.4681 5.53125 16.9588 2.46875 17.0565ZM26.5327 12.559C17.9825 11.84 10.8892 18.2085 11.2042 26.5313H18.2917C19.944 26.5313 21.1165 26.5313 22.0338 26.4554C22.9379 26.3825 23.4994 26.241 23.9442 26.015C24.8357 25.5606 25.5606 24.8357 26.015 23.9442C26.241 23.4994 26.381 22.9379 26.4554 22.0338C26.5313 21.115 26.5313 19.9425 26.5313 18.2917L26.5327 12.559ZM5.38542 8.66667C5.38542 9.7303 5.80794 10.7504 6.56004 11.5025C7.31214 12.2546 8.3322 12.6771 9.39583 12.6771C10.4595 12.6771 11.4795 12.2546 12.2316 11.5025C12.9837 10.7504 13.4063 9.7303 13.4063 8.66667C13.4063 7.60304 12.9837 6.58297 12.2316 5.83087C11.4795 5.07877 10.4595 4.65625 9.39583 4.65625C8.3322 4.65625 7.31214 5.07877 6.56004 5.83087C5.80794 6.58297 5.38542 7.60304 5.38542 8.66667ZM7.57292 8.66667C7.57292 8.1832 7.76497 7.71953 8.10684 7.37767C8.4487 7.03581 8.91237 6.84375 9.39583 6.84375C9.8793 6.84375 10.343 7.03581 10.6848 7.37767C11.0267 7.71953 11.2188 8.1832 11.2188 8.66667C11.2188 9.15013 11.0267 9.6138 10.6848 9.95566C10.343 10.2975 9.8793 10.4896 9.39583 10.4896C8.91237 10.4896 8.4487 10.2975 8.10684 9.95566C7.76497 9.6138 7.57292 9.15013 7.57292 8.66667Z"
              fill="white" />
          </svg>
        </a>
      </div>
    </div>
  </div>

  <div id="overlay2" style="display: none;">
  <div id="over-content2">
    <img src="{{ asset('assets/img/3024051 1.png') }}" alt="Delete Confirmation" />
    <p class="hed-text">Are you sure you want to delete selected data?</p>
    <p class="next-text">If you press yes, you can’t get your data back!</p>

    <form id="deleteManyForm" action="{{ route('filemanager.delete_many') }}" method="POST">
      @csrf
      @method('DELETE')
      <div id="dynamicInputs"></div>
      <button type="submit" class="yes-b2" id="deleteMany">Yes please!</button>
      <button type="button" id="cancelDelete" onclick="off2()" class="no-b">No cancel</button>
    </form>
  </div>

  <div id="overlay3" style="display: none;">
    <div id="over-content3">
      <img src="assets\img\People connecting puzzle online flat vector illustration 1.png" alt="" srcset="" />
      <p class="hed-text">
        Are you sure you want to publish your selected data?
      </p>
      <p class="next-text">
        if you press yes your data wil be public and any user can see and
        download it.
      </p>
      
        <button class="yes-b" id="share">Ok</button>
        <button class="no-b" onclick="off3()">Cancel</button>
    </div>
  </div>

  <!-- Bootstrap core JS-->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

  <script src="https://cdn.startbootstrap.com/sb-forms-latest.js"></script>
  <script src={{asset('front/js/fileManager.js')}}></script>
  <script>
    function searchFiles() {
      const search = document.getElementById('searchInput').value;
      const path = "{{$currentPath}}";;
      const url = `{{ route('filemanager.index') }}?search=${encodeURIComponent(search)}&path=${encodeURIComponent(path)}`;
      window.location.href = url;
    }

  </script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
    window.csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
    // Back button functionality (unchanged)
    document.getElementById('back')?.addEventListener('click', () => {
        const path = "{{$currentPath}}".split('/').slice(0, -1).join('/');
        const url = new URL(window.location.href);
        url.searchParams.set('path', encodeURI(path));
        url.searchParams.set('search', '');
        window.location.href = url.toString();
    });

  })
   
  </script>
</body>

</html>