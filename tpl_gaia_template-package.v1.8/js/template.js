var gaia = function (param) {
    jQuery(document).ready(function () {
        jQuery("#portfolio").tzPortfolioPlusIsotope({
            "params": param,
            "mainElementSelector": "#tpPortfolio",
            afterImagesLoaded: function () {
                gaia_lightbox();
            }
        });
    });
}