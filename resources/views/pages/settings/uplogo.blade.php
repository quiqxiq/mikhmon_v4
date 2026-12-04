<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa fa-upload"></i> {{ t('_upload_logo') }}</h3>
            </div>
            <div class="card-body">
                <div>
                    @if (!empty($notice))
                        <div class="box {{ $notice['type'] === 'success' ? 'bg-success' : 'bg-danger' }}">Alert!<br> {{ $notice['text'] }}</div>
                    @endif
                    <form action="" method="post" enctype="multipart/form-data">
                        <div class="pd-10">{{ t('_format_file_name') }} : logo-{{ $session }}.png </div>
                        <div class="input-group">
                            <div class="input-group-4 col-box-8">
                                <input style="cursor: pointer; " type="file" class="group-item group-item-l" name="UploadLogo">
                            </div>
                            <div class="input-group-2 col-box-4">
                                <input style="cursor: pointer; font-size: 14px; padding:8px;" class="group-item group-item-r" type="submit" value="{{ t('_upload') }}" title="Upload logo" name="submit">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="mr-t-10">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>{{ t('_list_logo') }}</th>
                                <th>{{ t('_action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logos as $file)
                                <tr>
                                    <td>
                                        <a href="javascript:window.open('./img/{{ rawurlencode($file) }}','_blank','width=300,height=300')"><img height="30px" src="./img/{{ rawurlencode($file) }}" title="Open {{ $file }}"></a><br><span>{{ $file }}</span>
                                    </td>
                                    <td>
                                        <a class="btn bg-danger" href="javascript:void(0)" data-mm-logo="{{ $file }}" data-mm-session="{{ $session }}" onclick="if(confirm('Sure to delete ' + this.getAttribute('data-mm-logo') + ' ?')){window.location='./admin.php?id=remove-logo&logo=' + encodeURIComponent(this.getAttribute('data-mm-logo')) + '&session=' + encodeURIComponent(this.getAttribute('data-mm-session'))}else{}"><i class="fa fa-trash"></i> {{ t('_delete') }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
