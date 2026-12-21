var $caroIt = null;
var carouselInterval = null;

function carouselStart() {
    $caroIt = $("#hcarousel > li").first();
    if (!$caroIt.length) {
        return;
    }
    $caroIt.addClass("show");
    carouselInterval = setInterval(carouselChange, 8000);
}

function carouselChange(forward = true) {
    if (!$caroIt || !$caroIt.length) {
        return;
    }
    var $slides = $caroIt.parent().children("li");
    if ($slides.length <= 1) {
        return;
    }

    $caroIt.removeClass("show");

    if ( forward ) {
        if ( $caroIt.is(":last-child") ) {
            $caroIt = $slides.first();
        } else {
            $caroIt = $caroIt.next("li");
        }
    } else {
        if ( $caroIt.is(":first-child") ) {
            $caroIt = $slides.last();
        } else {
            $caroIt = $caroIt.prev("li");
        }
    }

    $caroIt.addClass("show");
}

jQuery(document).ready(function() {

    $(".carousel_nav").on("click", function() {

        if (carouselInterval) {
            clearInterval(carouselInterval);
        }

        if ( $(this).hasClass("back") ) {
            carouselChange(false);
        } else {
            carouselChange(true);
        }

        if ($caroIt && $caroIt.length) {
            carouselInterval = setInterval(carouselChange, 8000);
        }

    } );
});
