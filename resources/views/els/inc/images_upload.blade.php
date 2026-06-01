<div class="form-group col-xs-12">
    <div class="images-upload">
        <p style="font-weight: 700;">Images</p>
        <input type="file" multiple name="productImageUpload" id="productImageUpload">
    </div>

    <div class="images-wrapper">
        <span id="isLoaderActive">
            <img src="data:image/svg+xml;base64,PHN2ZyB2aWV3Qm94PSIwIDAgNDQgNDQiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHBhdGggZD0iTTE1LjU0MiAxLjQ4N0EyMS41MDcgMjEuNTA3IDAgMDAuNSAyMmMwIDExLjg3NCA5LjYyNiAyMS41IDIxLjUgMjEuNSA5Ljg0NyAwIDE4LjM2NC02LjY3NSAyMC44MDktMTYuMDcyYTEuNSAxLjUgMCAwMC0yLjkwNC0uNzU2QzM3LjgwMyAzNC43NTUgMzAuNDczIDQwLjUgMjIgNDAuNSAxMS43ODMgNDAuNSAzLjUgMzIuMjE3IDMuNSAyMmMwLTguMTM3IDUuMy0xNS4yNDcgMTIuOTQyLTE3LjY1YTEuNSAxLjUgMCAxMC0uOS0yLjg2M3oiIGZpbGw9IiM5MTlFQUIiLz48L3N2Zz4K"
                 alt="" class="Polaris-Spinner Polaris-Spinner--colorTeal Polaris-Spinner--sizeLarge" draggable="false"
                 role="status">
        </span>
        <div class="images__list" id="images__list">
            @forelse ($images as $index => $image)
                @if (!empty($image))
                    <div class="image">
                        <div class="product-image-hover">
                            <img src="{{ $image }}" alt="img"/>
                        </div>
                        <div class="bg-img-hover">
                            <span class="remove-image">&#x2716;</span>
                        </div>
                    </div>
                @endif
            @empty
                <div class="image">
                    <div class="product-image-hover">
                        <img src="/images/no-img2.png" alt="img"/>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</div>

@push('after_styles')
    <style>
        #isLoaderActive {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            z-index: 100000000;
        }

        .images-upload {
            display: flex;
            justify-content: space-between;
        }

        .images-wrapper {
            display: flex;
        }

        .images__list {
            /*display: flex;*/
            /*flex-wrap: wrap;*/
        }

        div.image:first-child {
            height: 200px;
            width: 200px;
        }

        .bg-img-hover {
            position: absolute;
            height: 100%;
            width: 100%;
        }

        div.image:hover .bg-img-hover {
            box-shadow: inset 0 0 0 1000px rgba(223, 227, 232, .4);
        }

        div.image img {
            max-height: 100%;
            max-width: 100%;
        }

        div.image {
            position: relative;
            margin: 0 5px 5px 0;
            height: 100px;
            width: 100px;
            display: flex;
            align-items: center;
            float: left;
        }

        .remove-image {
            display: none;
            position: absolute;
            top: 5px;
            right: 10px;
        }

        .image:hover .remove-image {
            display: block;
            cursor: pointer;
        }

        .product-image-hover {
            height: 100%;
            width: 100%;
            display: flex;
            align-items: center;
        }
    </style>
@endpush

@push('after_scripts')
    <!-- Latest Sortable -->
    <script type="text/javascript" src="{{ asset('js/Sortable.js') }}"></script>

    <script>
      var Notify = (function (PNotify) {
        function _info(message) {
          return new PNotify({
            title: "Info",
            icon: false,
            hide: true,
            delay: 2000,
            text: message,
            type: "info"
          });
        }

        function _warning(message) {
          new PNotify({
            title: "Warning",
            icon: false,
            hide: true,
            delay: 4000,
            text: message,
            type: "warning"
          });
        }

        function _error(message) {
          return new PNotify({
            title: "Error",
            icon: false,
            hide: true,
            delay: 2000,
            text: message,
            type: "error"
          });
        }

        return {
          info: _info,
          warning: _warning,
          error: _error,
        }
      })(PNotify);

      var Loader = (function () {
        var _loader = $('#isLoaderActive');

        function _show() {
          if (_loader) {
            _loader.css('display', 'block');
          }
        }

        function _hide() {
          if (_loader) {
            _loader.css('display', 'none');
          }
        }

        return {
          show: _show,
          hide: _hide,
        };
      })();

      var imagesList = document.getElementById('images__list');
      var productId = $('.edit-product form').attr('id');

      $(document).ready(function() {
        var imagesQuantity = $('.images__list img').length;

        if (imagesQuantity === 0) {
          $('#images__list').prepend(
            '<div class="image"><div class="product-image-hover">' +
            '<img src="/images/no-img2.png" alt="product image"/>' +
            '</div>' +
            '<div class="bg-img-hover">' +
            '<span class="remove-image">&#x2716;</span>' +
            '</div></div>'
          );
        }
      });

      Sortable.create(imagesList, {
        onSort: function (evt) {
          Loader.show();
          var sortedImages = [];
          $('.images__list .image img').each(function (index, item) {
            sortedImages.push(item.src);
          });
          $.ajax({
            url: '{{backpack_url()}}' + '/products/' + productId + '/images/sort',
            type: 'put',
            data: JSON.stringify({
              sortedImages: sortedImages,
            }),
            contentType: "application/json",
            success: function (response) {
              Notify.info(response.message);
              Loader.hide();
            },
            error: function(error) {
              Loader.hide();
              var message = JSON.parse(error.responseText);
              Notify.error(message.error);
            }
          });
        },
      });

      $('.images-upload').on('change', '#productImageUpload', function (e) {
        Loader.show();
        var maxImageQuantity = 9;
        var uploadedImages = this.files.length;
        var currentImagesAmount = $('.images-wrapper').find('img').length - 1; // -1 - exclude loader img
        var totalImages = currentImagesAmount + uploadedImages;
        if (totalImages > maxImageQuantity) {
          Notify.warning("Maximum number of images was reached");
          Loader.hide();
          return;
        }

        var fd = new FormData();
        for (var i = 0; i < this.files.length; i++) {
          fd.append('files['+i+']', this.files[i]);
        }

        $.ajax({
          url: '{{backpack_url()}}' + '/products/' + productId + '/images',
          type: 'post',
          data: fd,
          contentType: false,
          processData: false,
          success: function (response) {
            Loader.hide();
            if (response.error) {
              Notify.error(response.error);
              return;
            }

            Notify.info(response.message);

            var firstImg = $('.images__list img').get(0);
            if (firstImg) {
              if (firstImg.src.indexOf('no-img2.png') !== -1) {
                firstImg.closest('.image').remove();
              }
            }
            var imagesList = $('.images__list');
            var images = imagesList.find('.image img');
            response.imgSrc.forEach(function(resSrc) {
              var foundImages = $.grep(images, function(image) {
                var imgSrc = image.currentSrc.replace('http:', '').split('?').shift();
                return imgSrc === resSrc;
              });

              if (foundImages.length !== 0) {
                $(foundImages.pop()).attr('src', resSrc + "?" + new Date().getTime());
                return;
              }

              imagesList.append('<div class="image">\n' +
                '<div class="product-image-hover">\n' +
                '<img src="' + resSrc + '" alt="img"/>\n' +
                '</div>\n' +
                '<div class="bg-img-hover">\n' +
                '<span class="remove-image">&#x2716;</span>\n' +
                '</div>\n' +
                '</div>');
            });

          },
          error: function(error) {
            Loader.hide();
            var message = JSON.parse(error.responseText);
            Notify.error(message.exception);
          }
        });
      });

      $('.images__list').on('click', 'span.remove-image', function (e) {
        var $currentImg = $(this);
        var $imgSrc = $currentImg.parent().prev().children().attr('src');

        (new PNotify({
          title: 'Confirm action',
          text: 'Delete current image?',
          delay: 120000,
          addclass: 'confirm_action',
          stack: {"dir1": "down", "dir2": "right", 'modal': true},
          confirm: {
            confirm: true,
          },
          buttons: {
            closer: false,
            sticker: false
          },
        })).get().on('pnotify.confirm', function () {
          Loader.show();
          $.ajax({
            url: '{{backpack_url()}}' + '/products/' + productId + '/images/delete',
            type: 'post',
            data: {
              imgSrc: $imgSrc
            },
            success: function (response) {
              Loader.hide();
              if (response.error) {
                Notify.error(response.error);
                return;
              }

              Notify.info(response.message);

              var $imgBlock = $currentImg.parent().prev();
              var imagesAmount = $('.images__list .image').length;
              $imgBlock.parent().remove();
              if (imagesAmount === 1) {
                $('.images__list').prepend(
                  '<div class="image"><div class="product-image-hover">' +
                  '<img src="/images/no-img2.png" alt="product image"/>' +
                  '</div>' +
                  '<div class="bg-img-hover">' +
                  '<span class="remove-image">&#x2716;</span>' +
                  '</div></div>'
                );
              }
            },
            error: function(error) {
              Loader.hide();
              var message = JSON.parse(error.responseText);
              Notify.error(message.exception);
            }
          });
        }).on('pnotify.cancel', function () {
        });
      });
    </script>
@endpush