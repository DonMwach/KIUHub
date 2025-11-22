<?php

    session_start();
    define('TITLE',"Create Blog | KIUHub");
    
    if(!isset($_SESSION['userId']))
    {
        header("Location: login.php");
        exit();
    }
    
    include 'includes/HTML-head.php';
?> 
        <link rel="stylesheet" type="text/css" href="css/comp-creation.css">

<style>
    /* === Image Preview Styles (Copied from create-event.php) === */
    .cover-img-preview {
        /* Constraints for a clean preview box */
        max-width: 100%; 
        max-height: 400px; 
        width: auto;
        height: auto;
        
        /* Make sure it fits nicely inside the container */
        display: block;
        margin: 0 auto; 
        
        /* Ensures the image content is visible, scaled down */
        object-fit: contain; 
        
        /* Visual enhancements */
        border: 2px dashed #aaa;
        padding: 5px;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    /* Center the button above the image */
    .image-upload-area {
        position: relative;
        text-align: center;
        padding-bottom: 20px; /* Space below the button */
    }
    
    .image-upload-button {
        position: static !important; /* Override position-absolute */
        margin-bottom: 15px;
    }
</style>
</head>

<body>

    <?php include 'includes/navbar.php'; ?>
    
    
    <div class="bg-contact2" style="background-image: url('img/black-bg.jpg');">
        <div class="container-contact2">
            
            <div class="wrap-contact2">
                <form class="contact2-form" action="includes/create-blog.inc.php" method='post' 
                        enctype="multipart/form-data">
                        
                    <div class="image-upload-area">
                        <label class="btn btn-primary image-upload-button">
                            🖼️ Choose Blog Cover Image <input type="file" id="imgInp" name='dp' hidden>
                        </label>
                        <img class="cover-img-preview" id="blah" src="#"> 
                    </div>
                        
                    <br><br>
                    <span class="contact2-form-title">
                        Create a Blog
                    </span>

                    <span class="text-center">
                    <?php
                        if(isset($_GET['error']))
                        {
                            if($_GET['error'] == 'emptyfields')
                            {
                                echo '<h5 class="text-danger">⚠️ *Fill In All The Fields</h5>';
                            }
                            else if ($_GET['error'] == 'catnametaken')
                            {
                                echo '<h5 class="text-danger">⚠️ *A category with the given name already exists</h5>';
                            }
                            else if ($_GET['error'] == 'sqlerror')
                            {
                                echo '<h5 class="text-danger">❌ *Website Error: Contact admin to have the issue fixed</h5>';
                            }
                        }
                        else if (isset($_GET['catcreation']) == 'success')
                        {
                            echo '<h5 class="text-success">✅ *Category successfully created</h5>';
                        }
                    ?>
                    </span>
                                        
                    <div class="wrap-input2 validate-input" data-validate="Name is required">
                        <input class="input2" type="text" id="title" name="btitle">
                        <span class="focus-input2" data-placeholder="Blog Title"></span>
                    </div>

                    <div class="wrap-input2 validate-input" data-validate = "Description is required">
                                                <textarea class="input2" id="content" name="bcontent"rows="20"></textarea>
                        <span class="focus-input2" data-placeholder="Blog Content"></span>
                    </div>

                    <div class="container-contact2-form-btn">
                        <div class="wrap-contact2-form-btn">
                            <div class="contact2-form-bgbtn"></div>
                                                    <button class="contact2-form-btn" type="submit" name="create-blog-submit">
                                Create Blog
                                                    </button>
                                                    
                        </div>
                    </div>
                                        <div class="text-center">
                                            <br><br><a class="btn btn-light btn-lg btn-block" href="blogs.php">
                                                View All Blogs</a>
                                        </div>
                </form>
            </div>
        </div>
    </div>
    
    
    
    <script src="js/jquery.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
        <script src="js/creation-main.js"></script>
        
        
                            <script>
                                var dp = 'img/blog-cover.png';
                                
                                // Set the default image source
                                $('#blah').attr('src', dp);
                                
                                function readURL(input) {

                                    if (input.files && input.files[0]) {
                                        var reader = new FileReader();

                                        reader.onload = function(e) {
                                            $('#blah').attr('src', e.target.result);
                                            
                                        }

                                        reader.readAsDataURL(input.files[0]);
                                    }
                                }

                                $("#imgInp").change(function() {
                                    readURL(this);
                                });
                                
                                
                            </script>
        
    </body>
</html>