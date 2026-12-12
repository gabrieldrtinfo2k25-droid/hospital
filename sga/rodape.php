</div>
<?php if (isset($_SESSION["usuario_id"])) { ?>
</div>
<?php } ?>
<?php if ($logado) { ?><script>
var prazo;
function verificarSessao() {
    clearTimeout(prazo);
    prazo = setTimeout(function () { window.location.replace("login.php?expirou=1"); }, 300000);
}
verificarSessao();
</script><?php } ?>
</body>
</html>
