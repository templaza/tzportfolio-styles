var folio = function (param, rwidth, rheight) {
    jQuery(document).ready(function () {
        jQuery("#portfolio").tzPortfolioPlusIsotope({
            "mainElementSelector": "#tpPortfolio",
            "params": param,
            afterColumnWidth: function (colCount, colWidth) {
                jQuery('#portfolio .element').map(function () {
                    var colHeight = (colWidth * rheight) / rwidth;
                    jQuery(this).find('.TzArticleMedia').height(colHeight);
                    if (jQuery(this).hasClass('tz_feature_item')) {
                        jQuery(this).width(colWidth * 2).find('.TzArticleMedia').height(colHeight * 2 + 40);
                    }
                });
            },
            afterImagesLoaded: function () {
                jQuery('.foliolightbox').remove();
                folio_lightbox();
            }
        });
    });
}