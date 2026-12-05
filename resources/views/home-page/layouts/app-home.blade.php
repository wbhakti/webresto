
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>Menu Kopinggir Jalan</title>
        <!-- Favicon-->
        <link rel="icon" type="image/x-icon" href="{{ asset('assets/favicon.ico') }}" />
        <!-- Bootstrap icons-->
        <link href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet" type="text/css">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet" />
        <!-- Core theme CSS (includes Bootstrap)-->
        <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <script src="{{ asset('vendor/jquery/jquery.min.js')}}"></script>
        <style>
            body {
                padding-top: 56px; /* Sesuaikan nilai ini dengan tinggi navbar */
            }
            .custom-navbar {
                background-color: #000; 
                color: white;
            }
            .custom-navbar .btn-outline-dark {
                color: #fff;
                border-color: #fff;
            }
            .custom-navbar .btn-outline-dark:hover {
                background-color: #fff;
                color: #000;
            }
        </style>
    </head>
    <body>
        <!-- Navigation-->
        <nav class="navbar custom-navbar fixed-top">
            <div class="container px-4 px-lg-5">

                <a class="navbar-brand" href="{{ url('/') }}" style="color:#fff;">
                    <b>Home</b>
                </a>

                <div class="d-flex align-items-center">

                    <a href="{{ route('order.tracking') }}"
                    class="btn btn-outline-light me-2">
                        <i class="fas fa-receipt me-1"></i>
                        Tracking
                    </a>

                    <form class="d-flex" action="/cart" method="GET">
                        <button class="btn btn-outline-dark" type="submit">
                            <i class="bi-cart-fill me-1"></i>
                            Cart
                            <span id="cart-badge"
                                class="badge bg-dark text-white ms-1 rounded-pill">
                                {{ $cartCount ?? 0 }}
                            </span>
                        </button>
                    </form>

                </div>
            </div>
        </nav>
        
        <!-- Section-->
        @yield('content')
        
        <!-- Footer-->
        <footer class="py-5 bg-dark" style="background-color: #000 !important;">
            <div class="container"><p class="m-0 text-center" style="color: #fff">Copyright &copy; Kopinggir Jalan by Star Group 2025</p></div>
        </footer>
        <!-- Bootstrap core JS-->
        <script src="{{ asset('frontend-vendor/bootstrap-5.2.3-dist/js/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('vendor/jquery-easing/jquery.easing.min.js') }}"></script>
        <!-- Core theme JS-->
        <script src="{{ asset('js/scripts.js') }}"></script>
    </body>
</html>
