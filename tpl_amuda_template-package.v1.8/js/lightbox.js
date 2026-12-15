var lightboxopen    =   false;
var amuda_lightbox  =   function () {
    if(jQuery('.tplAmuda').length > 0) {
        var hash = window.location.hash;
        var lightbox    =   function (clickid) {
            var $pic        = jQuery('.tplAmuda');
            var $clickid    = clickid;
            var $index      = 0;

            var getItems = function() {
                var items = [],
                    $el = '';
                $el = $pic.find('.tp-item-box-container');
                $el.each(function() {
                    var thumb   =   jQuery(this).find('.tpArticleMedia img').attr('src');
                    jQuery(this).find('a.amudaLink').each(function () {
                        var $href       = jQuery(this).attr('href'),
                            $dataid     = jQuery(this).attr('data-id');
                        if ($dataid !== 'undefined' && $dataid !== null) {
                            var item = {
                                src     : $href,
                                type    : 'iframe',
                                opts    : {
                                    thumb   : thumb
                                }
                            };
                            items.push(item);
                            if ($clickid === $dataid) $index = items.length-1;
                            return false;
                        }
                    });
                });
                return items;
            };

            if (lightboxopen === false) {
                var items       = getItems();
                if (jQuery(window).width()<768) {
                    var instance    = jQuery.fancybox.open(items, {
                        loop : true,
                        thumbs : {
                            autoStart : false
                        },
                        beforeShow: function( instance, slide ) {
                            lightboxopen = true;
                        },
                        afterClose: function( instance, slide ) {
                            lightboxopen = false;
                        },
                        afterShow: function (instance, slide) {
                            instance.update();
                        }
                    }, $index);
                } else {
                    var instance    = jQuery.fancybox.open(items, {
                        loop : true,
                        thumbs : {
                            autoStart : true
                        },
                        beforeShow: function( instance, slide ) {
                            lightboxopen = true;
                        },
                        afterClose: function( instance, slide ) {
                            lightboxopen = false;
                        },
                        afterShow: function (instance, slide) {
                            instance.update();
                        }
                    }, $index);
                }
            }
        };
        if (hash && lightboxopen === false) {
            lightbox(hash.replace('#', ''));
        }
        jQuery('.tplAmuda .amudaLink').on('click', function(event) {
            event.preventDefault();
            lightbox(jQuery(this).attr('data-id'));
        });
    }
};