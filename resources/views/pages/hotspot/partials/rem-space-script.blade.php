<script type="text/javascript">
    function remSpace() {
        var upName = document.getElementsByName("name")[0];
        if (!upName) { return; }
        var newUpName = upName.value.replace(/\s/g, "-");
        upName.value = newUpName;
        upName.focus();
    }
</script>
