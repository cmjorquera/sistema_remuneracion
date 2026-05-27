<div id="pantalla-cargando" class="pantalla-cargando">
    <div class="tabla-loader-box">
        <div class="tabla-loader"></div>
        <div class="tabla-loader-text">Cargando datos...</div>
    </div>
</div>
<script>
(function() {
    var MAX_WAIT = 3000;
    var hidden   = false;
    function hide() {
        if (hidden) return;
        hidden = true;
        var el = document.getElementById('pantalla-cargando');
        if (el) el.style.display = 'none';
    }
    /* Fallback: ocultar después de MAX_WAIT ms pase lo que pase */
    setTimeout(hide, MAX_WAIT);
    /* Si DataTables ya llamó fadeOut antes del timeout, no hacemos nada */
    window.__ocultarCargando = hide;
})();
</script>
