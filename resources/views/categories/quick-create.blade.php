<div class="modal fade" id="quickCategoryModal" tabindex="-1" aria-labelledby="quickCategoryTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="quickCategoryForm" method="POST" action="{{ route('categories.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="quickCategoryTitle">إضافة فئة جديدة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body">
                    <label for="quickCategoryName" class="form-label">اسم الفئة <span class="text-danger">*</span></label>
                    <input id="quickCategoryName" name="name" class="form-control" maxlength="255" required>
                    <div id="quickCategoryError" class="text-danger small mt-2" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary" id="quickCategorySubmit">إضافة الفئة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
(function () {
    var form = document.getElementById('quickCategoryForm');
    var select = document.getElementById('categorySelect');
    var error = document.getElementById('quickCategoryError');
    var submit = document.getElementById('quickCategorySubmit');

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        error.textContent = '';
        submit.disabled = true;

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
            },
            body: new FormData(form),
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    var message = data.errors && data.errors.name ? data.errors.name[0] : 'تعذر إضافة الفئة. حاول مرة أخرى.';
                    throw new Error(message);
                }
                return data;
            });
        }).then(function (category) {
            var option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            option.selected = true;
            select.appendChild(option);
            form.reset();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('quickCategoryModal')).hide();
        }).catch(function (requestError) {
            error.textContent = requestError.message;
        }).finally(function () {
            submit.disabled = false;
        });
    });
}());
</script>
@endpush
