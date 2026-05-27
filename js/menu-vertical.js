(function ($) {

    /**
     * iniciarMenuVertical()
     * Inicializa (o re-inicializa) los handlers del menú vertical.
     * Se expone globalmente para poder llamarla tras un reload AJAX del sidebar.
     */
    function iniciarMenuVertical() {

        // Limpiar handlers y flechas previos para evitar duplicados
        $('#cssmenu li.has-sub > a').off('click.menuv');
        $('#cssmenu li.has-sub > a .arrow').remove();

        // Agregar flecha chevron a items con submenú
        $('#cssmenu li.has-sub > a').append('<i class="fa fa-chevron-right arrow"></i>');

        // Toggle acordeón al hacer clic en un item con hijos
        $('#cssmenu li.has-sub > a').on('click.menuv', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $li = $(this).parent('li');

            if ($li.hasClass('open')) {
                // Cerrar este item y todos sus descendientes
                $li.removeClass('open');
                $li.find('li').removeClass('open');
                $li.find('ul').slideUp(220);
            } else {
                // Cerrar hermanos abiertos del mismo nivel
                $li.siblings('li.open').each(function () {
                    $(this).removeClass('open');
                    $(this).find('li').removeClass('open');
                    $(this).find('ul').slideUp(220);
                });
                // Abrir este item
                $li.addClass('open');
                $li.children('ul').slideDown(220);
            }
        });
    }

    // Exponer globalmente para que principal.php pueda llamarla tras AJAX
    window.iniciarMenuVertical = iniciarMenuVertical;

    // Inicializar al cargar la página
    $(document).ready(function () {
        iniciarMenuVertical();
    });

}(jQuery));
