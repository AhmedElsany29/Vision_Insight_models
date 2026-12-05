<!DOCTYPE html>
<html>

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
  <title>Vision</title>
  <link rel="stylesheet" href="{{asset('front/css/filemanager.css')}}">
  <link rel="stylesheet" href="{{asset('front/css/gallery.css')}}">
  <link rel="stylesheet" href="{{asset('front/css/styles.css')}}">

  <link href="css/st.css" rel="stylesheet" />
</head>

<body class="background">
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

  <div class="cardi3">
    <br /><br /><br />
    <div class="content">
      <div class="circle">
        <p>uploaded</p>
        <p class="num">100</p>
        <p>last month</p>
      </div>
      <div class="circle">
        <p>uploaded</p>
        <p class="num">20</p>
        <p>last week</p>
      </div>
      <div class="circle">
        <p>uploaded</p>
        <p class="num">10</p>
        <p>today</p>
      </div>
    </div>
    <br />
    <!-- //////////////////////////////////////////////////////////////////////////////////////// -->
    <form action="">
      <div class="files1">
        <div class="search">
          <div class="group">
            <svg class="icon" aria-hidden="true" viewBox="0 0 24 24">
              <g>
                <path
                  d="M21.53 20.47l-3.66-3.66C19.195 15.24 20 13.214 20 11c0-4.97-4.03-9-9-9s-9 4.03-9 9 4.03 9 9 9c2.215 0 4.24-.804 5.808-2.13l3.66 3.66c.147.146.34.22.53.22s.385-.073.53-.22c.295-.293.295-.767.002-1.06zM3.5 11c0-4.135 3.365-7.5 7.5-7.5s7.5 3.365 7.5 7.5-3.365 7.5-7.5 7.5-7.5-3.365-7.5-7.5z">
                </path>
              </g>
            </svg>
            <form method="GET" action="{{ route('visionai.index') }}">
              <input name="search" placeholder="Search" type="search" class="input" value="{{ $searchQuery }}" />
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
                    fill="black" />
                </svg>
              </span>
            </p>
            <span class="tooltipsort">
              <ul>
                <li><a
                    href="{{ route('visionai.index', ['sort' => 'created_at', 'direction' => $direction === 'asc' ? 'desc' : 'asc', 'search' => $searchQuery]) }}">sort
                    by date</a></li>
                <li><a
                    href="{{ route('visionai.index', ['sort' => 'name', 'direction' => $direction === 'asc' ? 'desc' : 'asc', 'search' => $searchQuery]) }}">sort
                    by alphabet</a></li>
              </ul>
            </span>
          </div>
          <p id="sel" onclick="toggleSelectAll()">select all</p>
          <form action="{{ route('visionai.deleteAll') }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="p-btn1"
              onclick="return confirm('Are you sure you want to delete all files?')">Delete All</button>
          </form>
        </div>

        <div class="files2">
          <div class="folders">
            @foreach ($folders as $folder)
          <div class="card-item">
            <div class="image-container">
            <input type="checkbox" class="checkbox file-checkbox" id="checkbox_{{ $folder->id }}"
              data-id="{{ $folder->id }}" />
            <label for="checkbox_{{ $folder->id }}">
              <img src="{{ asset('front/img/Group 7.png') }}" alt="{{ $folder->name }}" />
            </label>
            </div>
            <h5>{{ $folder->name }}</h5>
            @if (isset($predictions[$folder->id]))
          <p class="result">Result: {{ $predictions[$folder->id]->result }} (Model:
          {{ $predictions[$folder->id]->aiModel->name }})</p>
        @endif
            <form action="{{ route('visionai.deleteFile', $folder->id) }}" method="POST" style="display:inline;">
            @csrf
            @method('DELETE')
            <button type="submit" class="p-btn"
              onclick="return confirm('Are you sure you want to delete this folder?')">Delete</button>
            </form>
          </div>
      @endforeach

            @foreach ($files as $file)
          <div class="card-item">
            <div class="image-container">
            <input type="checkbox" class="checkbox file-checkbox" id="checkbox_{{ $file['id'] }}"
              data-id="{{ $file['id'] }}" />
            <label for="checkbox_{{ $file['id'] }}">
              <img src="{{ $file['location'] }}" alt="{{ $file['name'] }}" />
            </label>
            </div>
            <h5>{{ $file['name'] }}</h5>
            @if (isset($predictions[$file['id']]))
          <p class="result">Result: {{ $predictions[$file['id']]->result }} (Model:
          {{ $predictions[$file['id']]->aiModel->name }})</p>
        @endif
            <form action="{{ route('visionai.deleteFile', $file['id']) }}" method="POST" style="display:inline;">
            @csrf
            @method('DELETE')
            <button type="submit" class="p-btn"
              onclick="return confirm('Are you sure you want to delete this file?')">Delete</button>
            </form>
          </div>
      @endforeach
          </div>
        </div>
      </div>
      <form action="{{ route('visionai.predict') }}" method="POST" id="predictForm">
        @csrf
        <div class="dropdown1">
          <button class="dropbtn1">
            choose model<svg width="27" height="27" viewBox="0 0 46 30" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M23 23.3297L28.4204 17.9074L31.1324 20.6176L23 28.75L14.8676 20.6176L17.5797 17.9074L23 23.3297Z"
                fill="black" />
            </svg>
          </button>
          <div class="dropdown-content">
            @foreach ($aiModels as $model)
        <a href="#" data-id="{{ $model->id }}" class="model-option">{{ $model->name }}</a>
      @endforeach
          </div>
        </div>
        <input type="hidden" name="model_id" id="selectedModelId">
        <input type="hidden" name="file_ids" id="selectedFileIds">
        <button class="p-btn" type="submit">predict</button>
      </form>

      @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif
      @if (session('error'))
      <div class="alert alert-danger">{{ session('error') }}</div>
    @endif


      <script>
        document.addEventListener('DOMContentLoaded', function () {
          const checkboxes = document.querySelectorAll('.file-checkbox');
          const modelOptions = document.querySelectorAll('.model-option');
          const selectedModelId = document.getElementById('selectedModelId');
          const selectedFileIds = document.getElementById('selectedFileIds');

          function toggleSelectAll() {
            const allChecked = Array.from(checkboxes).every(checkbox => checkbox.checked);
            checkboxes.forEach(checkbox => checkbox.checked = !allChecked);
            updateSelectedFiles();
          }

          function updateSelectedFiles() {
            const checkedIds = Array.from(checkboxes)
              .filter(checkbox => checkbox.checked)
              .map(checkbox => checkbox.getAttribute('data-id'));
            selectedFileIds.value = JSON.stringify(checkedIds);
          }

          checkboxes.forEach(checkbox => checkbox.addEventListener('change', updateSelectedFiles));

          modelOptions.forEach(option => {
            option.addEventListener('click', function (e) {
              e.preventDefault();
              modelOptions.forEach(opt => opt.classList.remove('selected'));
              this.classList.add('selected');
              selectedModelId.value = this.getAttribute('data-id');
            });
          });

          const initialModel = modelOptions[0];
          if (initialModel) {
            initialModel.classList.add('selected');
            selectedModelId.value = initialModel.getAttribute('data-id');
          }

          updateSelectedFiles();
          document.getElementById('sel').addEventListener('click', toggleSelectAll);
        });
      </script>
      <div class="footer-back">
        <div class="social d-flex justify-content-center1 pb-3">
          <a class="mx-2" href="#!"><i class="fab fa-twitter"></i></a>
          <a class="mx-2" href="#!"><i class="fab fa-facebook-f"></i></a>
          <a class="mx-2" href="#!"><i class="fab fa-github"></i></a>
        </div>

        <!-- Footer-->
        <footer class="footer pb-3 small text-center1 text-white-50">
          <div class="container px-4 px-lg-5">Copyright &copy; infinity</div>
        </footer>
      </div>

      <script src={{asset('front/js/puplic.js')}}></script>
      <script src={{asset('front/js/gallery.js')}}></script>
      <script src={{asset('front/js/js/upload.js')}}></script>


</body>

</html>