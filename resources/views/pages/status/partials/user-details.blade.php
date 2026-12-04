<section>
    <div class="card">
        <div class="card-header">
            <h3>
                <i class="fa fa-user mr-1"></i>
                User Details
            </h3>
        </div>
        <div class="card-body">
            <div style="overflow-x:auto;">
                <table class="table table-bordered table-hover text-nowrap">
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td>{{ $row['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        </div>
    </div>
</section>
