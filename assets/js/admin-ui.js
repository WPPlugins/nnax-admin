(function($){
  $(function(){
    var isReadonly = window.nnaxAdmin && window.nnaxAdmin.canEdit === false;

    function disableReadonlyControls() {
      if (!isReadonly) {
        return;
      }

      $('.nnax-admin')
        .find('input, select, textarea, button')
        .not('[type="hidden"]')
        .prop('disabled', true);

      $('.nnax-admin')
        .find('a.nnax-btn, .button')
        .addClass('is-disabled')
        .attr('aria-disabled', 'true')
        .on('click', function(e){
          e.preventDefault();
        });

      $('.nnax-admin .wp-picker-container')
        .find('button, input, select, textarea')
        .prop('disabled', true);
    }

    function initColorPickers($inputs) {
      $inputs.each(function(){
        var $input = $(this);

        if (!$input.hasClass('wp-color-picker')) {
          $input.wpColorPicker();
        }
      });

      disableReadonlyControls();
    }

    // Color pickers
    initColorPickers($('.nnaxadmin-color'));
    disableReadonlyControls();

    window.nnaxAdminInitColorPickers = initColorPickers;

    // Media select
    $(document).on('click', '.nnaxadmin-media-button', function(e){
      if (isReadonly) {
        e.preventDefault();
        return;
      }

      e.preventDefault();
      var target = $($(this).data('target'));
      var mediaFrameTitle = window.nnaxAdmin && window.nnaxAdmin.mediaFrameTitle ? window.nnaxAdmin.mediaFrameTitle : '';
      var mediaFrameButton = window.nnaxAdmin && window.nnaxAdmin.mediaFrameButton ? window.nnaxAdmin.mediaFrameButton : '';
      var frame = wp.media({
        title: mediaFrameTitle,
        button: {
          text: mediaFrameButton
        },
        multiple: false
      });
      frame.on('select', function(){
        var attachment = frame.state().get('selection').first().toJSON();
        target.val(attachment.url);
      });
      frame.open();
    });

    // Sortable order for menu
    var $list = $('#nnaxadmin-sortable');
    if ($list.length) {
      $list.sortable({
        stop: function(){
          var order = {};
          $list.find('.nnaxadmin-sort-item').each(function(i,li){
            order[$(li).data('slug')] = i+1;
          });
          $('#nnaxadmin-order-json').val(JSON.stringify(order));
        }
      });
      // init populate order
      var initOrder = {};
      $list.find('.nnaxadmin-sort-item').each(function(i,li){ initOrder[$(li).data('slug')] = i+1; });
      $('#nnaxadmin-order-json').val(JSON.stringify(initOrder));

      if (isReadonly) {
        $list.sortable('disable');
      }
    }

    // Unhide all
    document.addEventListener('click', function(e){
      if(e.target && e.target.id === 'nnaxadmin-unhide-all'){
        if (isReadonly) {
          e.preventDefault();
          return;
        }
        e.preventDefault();
        document.querySelectorAll('input[name="nnaxadmin_menu_settings[hidden][]"]').forEach(cb => cb.checked = false);
      }
    });

    // Custom file input labels
    $('.nnax-file--custom').each(function(){
      var input = this;
      var $input = $(input);
      var $wrap = $input.closest('.nnax-file-upload');
      var $name = $wrap.find('.nnax-file-upload__name');
      var emptyLabel = $name.data('empty-label') || (window.nnaxAdmin && window.nnaxAdmin.fileEmptyLabel) || '';

      function updateFileLabel() {
        var label = emptyLabel;

        if (input.files && input.files.length > 0) {
          label = input.files.length === 1 ? input.files[0].name : input.files.length + ' files';
        }

        $name.text(label);
      }

      $input.on('change', updateFileLabel);
      updateFileLabel();
    });

    // Dialog warning for hiding nnaxadmin-general
    const $generalCb = $('input[name="nnaxadmin_menu_settings[hidden][]"][value="nnaxadmin-general"]');
    const dialog = document.getElementById('nnax-menu-warning-dialog');
    
    if ($generalCb.length && dialog) {
      const $dialog = $(dialog);
      let isConfirmed = false;

      $generalCb.on('click', function(e) {
        // Only trigger modal when checking, not unchecking
        if (this.checked && !isConfirmed) {
          e.preventDefault();
          dialog.showModal();
        } else {
          isConfirmed = false;
        }
      });

      $('#nnax-dialog-cancel').on('click', function() {
        isConfirmed = false;
        $generalCb.prop('checked', false);
        dialog.close();
      });

      $('#nnax-dialog-confirm').on('click', function() {
        isConfirmed = true;
        $generalCb.prop('checked', true);
        dialog.close();
      });

      $dialog.on('cancel', function() {
        isConfirmed = false;
        $generalCb.prop('checked', false);
      });
    }
  });
})(jQuery);
