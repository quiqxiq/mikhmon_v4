<link rel="stylesheet" href="./css/editor.min.css">
<script src="./js/editor.min.js"></script>
<style>
    .CodeMirror {
        border: 1px solid #2f353a;
        height: 505px;
    }

    textarea {
        font-size: 12px;
        border: 1px solid #2f353a;
    }
</style>

<div class="row">
    <div class="col-9">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-edit"></i> {{ t('_template_editor') }}</h3>
            </div>
            <div class="card-body">
                <form autocomplete="off" method="post" action="">
                    <table class="table">
                        <tr>
                            <td>
                                <div class="row">
                                    <div class="col-4 col-box-12">
                                        <button type="submit" title="Save template" class="btn bg-primary" name="save"><i class="fa fa-save"></i> {{ t('_save') }}</button>
                                        <a class="btn bg-green" href="{{ $preview_url }}" title="View voucher with Logo"><i class="fa fa-image"></i> </a>
                                        <a class="btn bg-green" href="{{ $preview_qr_url }}" title="View voucher with  QR"><i class="fa fa-qrcode"></i> </a>
                                    </div>
                                    <div class="col-8 pd-t-5 pd-b-5 col-box-12">
                                        <div class="input-group">
                                            <div class="input-group-3">
                                                <div class="group-item group-item-l pd-2p5 text-center">Template</div>
                                            </div>
                                            <div class="input-group-3">
                                                <select style="padding:4.2px;" class="group-item group-item-m" onchange="if(this.value){window.location.href=this.value+'&session='+{{ $session_json }};}">
                                                    <option>{{ $template_label }}</option>
                                                    @foreach ($template_options as $option)
                                                        <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="input-group-3">
                                                <div class="group-item group-item-m pd-2p5 text-center">Reset</div>
                                            </div>
                                            <div class="input-group-3">
                                                <select style="padding:4.2px;" class="group-item group-item-r" onchange="if(this.value){window.location.href=this.value+'&session='+{{ $session_json }};}">
                                                    <option>{{ $template_label }}</option>
                                                    @foreach ($reset_options as $option)
                                                        <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                    <textarea class="bg-dark" id="editorApp" name="editor" style="width:100%" height="700">{{ $editor_content }}</textarea>
                </form>
                @if ($save_error !== '')
                    <div class="alert bg-danger text-white mr-t-10">{{ $save_error }}</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="card-header">
                <h3>Variable</h3>
            </div>
            <div class="card-body">
                <textarea id="var" class="bg-dark" readonly rows="39" style="width:100%" disabled>{{ $variables_content }}</textarea>
            </div>
        </div>
    </div>
</div>

<script src="./js/settings-vouchereditor.js"></script>
