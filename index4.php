<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wedding Showroom Invitation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #be3494;
        }
        body {
            background-color: #f8f9fa;
        }
        .hero {
            background-color: #be3494;
            background-size: cover;
            background-position: center;
            color: white;
            padding: 80px 0;
            position: relative;
        }

        /* Opacity Layer */
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(245, 164, 227, 0.233);
            z-index: 1;
        }

        .hero .container {
            position: relative;
            z-index: 2;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .ticket-select {
            cursor: pointer;
        }
        .creative-section {
            text-align: center;
        }

        .creative-sections-background::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 100 100'%3E%3Cpath d='M0 60 Q50 30 10 60 T300 100 V100 H0 Z' fill='%23FFFFFF' fill-opacity='0.3'/%3E%3C/svg%3E");
    background-size: 100% auto; /* Adjusted to make the wave smaller */
    background-position: left; /* Position the wave at the bottom */
    background-repeat: no-repeat;
    z-index: 0;
}
        .creative-section img {
            max-width: 100%;
            border-radius: 10px;
        }
        input.form-control, textarea.form-control, select.form-select {
            border: none;
            border-bottom: 1px solid #8a8989;
            border-radius: 0;
            box-shadow: none !important;
            background-color: transparent;
        }

        input.form-control:focus, textarea.form-control:focus, select.form-select:focus {
            border-bottom: 1px solid #ffc5ee; 
        }

        .input-group .form-control{
            padding-right: 40px;
        }
        .input-group-text {
            border: none;
            background: transparent;
            padding-left: 5px;
        }
        .facolor {
            color: #cccacaab !important;
        }

        input::placeholder,
        textarea::placeholder,
        select::placeholder {
            color: #9d9d9d; 
        }

        .img-mask
        {
            -webkit-mask-image: url('assets/img/mask.png');
  mask-image: url('assets/img/mask.png');
  -webkit-mask-position: center center;
  mask-position: center center;
  -webkit-mask-repeat: no-repeat;
  mask-repeat: no-repeat;
  -webkit-mask-size: cover;
  mask-size: cover;
        }
        .container-flexbox {
    display: flex;
    justify-content: center; /* Center horizontally */
    align-items: center;     /* Center vertically */
    height: 200px; /* Or any height you want for the container */
    border: 1px solid #000; /* Just to see the container */
}
        
    </style>
</head>
<body>

<div class="container-fluid hero creative-sections-background">
    <div class="container ">
        
        <div class="row align-items-center">
            <div class="row g-0">
            <!-- Left Side: Form -->
            <div class="col-lg-6">
                <div class="form-container">
                    <h2 class="text-center text-primary">You're Invited!</h2>
                    <p class="text-center text-muted">Join us for the grand opening of our Wedding Showroom.</p>
                  
                    <form>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Enter your name" required>
                                <span class="input-group-text bg-transparent border-0">
                                    <i class="fas fa-user facolor"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Age</label>
                            <div class="input-group">
                                <input type="number" class="form-control" placeholder="Enter your age" required>
                                <span class="input-group-text bg-transparent border-0">
                                    <i class="fas fa-birthday-cake facolor"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Gender</label>
                            <div class="input-group">
                                <select class="form-select" required>
                                    <option value="" selected disabled>Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                                <span class="input-group-text bg-transparent border-0">
                                    <i class="fas fa-venus-mars facolor"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone (WhatsApp)</label>
                            <div class="input-group">
                                <input type="tel" class="form-control" placeholder="Enter WhatsApp number" required>
                                <span class="input-group-text bg-transparent border-0">
                                    <i class="fas fa-phone-alt facolor"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Pincode</label>
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Enter Pincode" required>
                                <span class="input-group-text bg-transparent border-0">
                                    <i class="fas fa-map-pin facolor"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Address (Optional)</label>
                            <div class="input-group">
                                <textarea class="form-control" rows="2" placeholder="Enter your address"></textarea>
                                <span class="input-group-text bg-transparent border-0">
                                    <i class="fas fa-home facolor"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Ticket Category</label>
                            <div class="input-group">
                                <select class="form-select ticket-select" required>
                                    <option value="" selected disabled>Select Ticket Type</option>
                                    <option value="Fanpit Standing">Fanpit Standing</option>
                                    <option value="Gold Standing">Gold Standing</option>
                                </select>
                                <span class="input-group-text bg-transparent border-0">
                                    <i class="fas fa-ticket-alt facolor"></i>
                                </span>
                            </div>
                        </div>
                    
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary" style="background: var(--primary-color); border: none;">
                                Get Your Invite
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Side: Creativity -->
            
            <div class="col-lg-6 creative-section position-relative overflow-hidden ">
                <div class="position-absolute w-100 h-100 bg-dark opacity-50"></div>
                <div class="position-absolute w-100 h-100" style="background: radial-gradient(circle, rgba(255,105,180,0.7) 0%, rgba(0,0,0,0.7) 100%);"></div>
                <div class="position-relative z-1 p-5">
                    <h2 class="display-4 text-light text-shadow">Step Into Elegance</h2>
                    <p class="lead text-light text-shadow">Experience a world of exquisite wedding fashion and timeless beauty.</p>
                    <img src="assets/img/swayamvara_logo.jpg" alt="Wedding Showroom" class="img-fluid rounded-circle border border-light border-5 mx-auto d-block mb-4" style="max-width: 250px;">
                    <p class="text-light text-shadow">Be part of the celebration and enjoy an exclusive preview of our latest collection.</p>
                    <a href="#" class="btn btn-light btn-lg mt-3" style="color: #be3494;">Discover More</a>
                </div>
              
            </div>
        </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
