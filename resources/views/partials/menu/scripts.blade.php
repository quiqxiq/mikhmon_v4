<script>
$(document).ready(function(){
@if ($is_admin)
  $(".connect").click(function(){
    notify({{ \Illuminate\Support\Js::from($t['connecting']) }});
    connect(this.id)
  });
  $(".stheme").change(function(){
    notify({{ \Illuminate\Support\Js::from($t['loading_theme']) }});
    stheme(this.value)
  });
  $(".slang").change(function(){
    notify({{ \Illuminate\Support\Js::from($t['loading']) }});
    stheme(this.value)
  });
@else
  $(".connect").change(function(){
    notify({{ \Illuminate\Support\Js::from($t['connecting']) }});
    connect(this.value)
  });
  $(".stheme").change(function(){
    notify({{ \Illuminate\Support\Js::from($t['loading_theme']) }});
    stheme(this.value)
  });
@endif
});
</script>
