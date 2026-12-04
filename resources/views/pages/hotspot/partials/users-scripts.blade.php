<script>
    window.mmHotspotUsersConfig = {
        session: {!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        currency: {!! json_encode($currency ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        progressive: {{ $progressive ? 'true' : 'false' }},
        printAlert: {!! json_encode($print_alert, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    };
</script>
<script src="./js/mm-pagination.js"></script>
<script src="./js/hotspot-users.js"></script>
