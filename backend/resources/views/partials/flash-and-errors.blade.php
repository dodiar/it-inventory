@if ($errors->any())
    <div class="alert alert-danger alert-dismissible mb-3" role="alert">
        <div class="d-flex">
            <div>
                <h4 class="alert-title">Validasi Gagal</h4>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
