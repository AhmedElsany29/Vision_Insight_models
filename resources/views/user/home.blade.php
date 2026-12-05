@extends('layout.app_2')
@section('content')

    <section class="about-section text-center1" id="about">
        <div class="container px-4 px-lg-5">
            <div class="row gx-4 gx-lg-5 justify-content-center1">
                <div class="col-lg-8">
                    <h2 class="text-white mb-4">VISIONAI INSIGHT</h2>
                    <p class="text-white-50">
                        In the rapidly advancing field of artificial intelligence, image analysis and object detection are
                        becoming increasingly important across various domains. From healthcare to security, and from
                        personal hobbies to professional applications, the ability to accurately analyze and detect objects
                        within images has widespread benefits. Our website aims to make these powerful AI tools acc’essible
                        to everyone, regardless of their technical background, by providing an easy-to-use platform for
                        image analysis and object detection.
                    </p>
                </div>

    </section>
    <!-- Projects-->
    <section class="row projects-section bg-light" id="projects">

        <section id="price-section">
            <div class="container">
                <div class="row justify-content-center1 gapsectionsecond">
                    <div class="col-lg-7 text-center1">
                        <div class="title-big pb-3 mb-3">
                            <h3>SERVICE PRICES</h3>
                        </div>
                        <p class="description-p text-muted pe-0 pe-lg-0">
                            Lorem ipsum dolor sit amet consectetur adipisicing elit. Natus quas optio reiciendis deleniti
                            voluptatem facere sequi, quia, est sed dicta aliquid quidem facilis culpa iure perferendis?
                            Dolor ad quia deserunt.
                        </p>
                    </div>
                </div>
                <div class="row pt-5">
                    <div class="col-lg-4 pb-5 pb-lg-0">
                        <div class="wrap-price">
                            <div class="price-innerdetail text-center1">
                                <h5>MINIMUM BASIC SERVICE</h5>
                                <p class="prices">150$</p>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Photoshoot duration
                                    </span>
                                    <span class="float-right">4 Hours</span>
                                </div>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Number photo</span>
                                    <span class="float-right">50 - 200</span>
                                </div>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Consultation</span>
                                    <span class="float-right">Style</span>
                                </div>
                                <a href="#" class="btn btn-secondary mt-5">Schedule</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 pb-5 pb-lg-0">
                        <div class="wrap-price center-wrap">
                            <div class="price-innerdetail text-center1">
                                <h5>PRO SERVICE</h5>
                                <p class="prices">350$</p>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Photoshoot duration
                                    </span>
                                    <span class="float-right">4 Hours</span>
                                </div>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Number photo</span>
                                    <span class="float-right">50 - 200</span>
                                </div>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Consultation</span>
                                    <span class="float-right">Style</span>
                                </div>
                                <a href="#" class="btn btn-secondary mt-5">Schedule</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 pb-5 pb-lg-0">
                        <div class="wrap-price">
                            <div class="price-innerdetail text-center1">
                                <h5>STANDART SERVICE</h5>
                                <p class="prices">250$</p>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Photoshoot duration
                                    </span>
                                    <span class="float-right">4 Hours</span>
                                </div>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Number photo</span>
                                    <span class="float-right">50 - 200</span>
                                </div>
                                <div class="detail-pricing">
                                    <span class="float-left"> <i class="bi bi-check2-circle"></i> Consultation</span>
                                    <span class="float-right">Style</span>
                                </div>
                                <a href="#" class="btn btn-secondary mt-5">Schedule</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </section>
    <!-- Signup-->
    <section class="signup-section" id="signup">
        <div class="container px-4 px-lg-5">
            <div class="row gx-4 gx-lg-5">
                <div class="col-md-10 col-lg-8 mx-auto text-center1">
                    <i class="far fa-paper-plane fa-2x mb-2 text-white"></i>
                    <h2 class="text-white mb-5">Subscribe to receive updates!</h2>

                    <form action="{{url('/homes')}}" class="form-signup" method="post">
                        @csrf
                        @method('POST')
                        <div class="row input-group-newsletter">
                            <div class="col">
                                <input type="email" name="email" class="form-control" id="emailAddress"
                                    placeholder="Enter email address." />
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-primary1">Submit</button>
                            </div>

                        </div>
                        <div class="invalid-feedback mt-2" data-sb-feedback="emailAddress:required">An email is required.
                        </div>
                        <div class="invalid-feedback mt-2" data-sb-feedback="emailAddress:email">Email is not valid.</div>
                        <!-- Submit success message-->
                        <!---->
                        <!-- This is what your users will see when the form-->
                        <!-- has successfully submitted-->
                        <div class="d-none" id="submitSuccessMessage">
                            <div class="text-center1 mb-3 mt-2 text-white">
                                <div class="fw-bolder">Form submission successful!</div>
                                To activate this form, sign up at
                                <br />
                                <a
                                    href="{{asset('front')}}/https://startbootstrap.com/solution/contact-forms">https://startbootstrap.com/solution/contact-forms</a>
                            </div>
                        </div>
                        <!-- Submit error message-->
                        <!---->
                        <!-- This is what your users will see when there is-->
                        <!-- an error submitting the form-->
                        <div class="d-none" id="submitErrorMessage">
                            <div class="text-center1 text-danger mb-3 mt-2">Error sending message!</div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <!-- Contact-->
    <section class="contact-section bg-black">
        <div class="container px-4 px-lg-5">
            <div class="row gx-4 gx-lg-5">
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="card py-4 h-100">
                        <div class="card-body text-center1">
                            <i class="fas fa-map-marked-alt text-primary mb-2"></i>
                            <h4 class="text-uppercase m-0">Address</h4>
                            <hr class="my-4 mx-auto" />
                            <div class="small text-black-50">Eygpt,Zagazig univercity</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="card py-4 h-100">
                        <div class="card-body text-center1">
                            <i class="fas fa-envelope text-primary mb-2"></i>
                            <h4 class="text-uppercase m-0">Email</h4>
                            <hr class="my-4 mx-auto" />
                            <div class="small text-black-50"><a href="#!">infinity@gmail.com</a></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <div class="card py-4 h-100">
                        <div class="card-body text-center1">
                            <i class="fas fa-mobile-alt text-primary mb-2"></i>
                            <h4 class="text-uppercase m-0">Phone</h4>
                            <hr class="my-4 mx-auto" />
                            <div class="small text-black-50">+20 00000000</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="social d-flex justify-content-center1">
                <a class="mx-2" href="#!"><i class="fab fa-twitter"></i></a>
                <a class="mx-2" href="#!"><i class="fab fa-facebook-f"></i></a>
                <a class="mx-2" href="#!"><i class="fab fa-github"></i></a>
            </div>
        </div>
    </section>

@endsection