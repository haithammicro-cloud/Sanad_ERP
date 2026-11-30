@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4 border-bottom pb-3">
        <h2>{{ __('subscription_types.page_title') }}</h2>
        <p class="text-muted mb-0">{{ __('subscription_types.page_subtitle') }}</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <!-- إضافة نوع اشتراك جديد -->
        <div class="col-md-5 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">{{ __('subscription_types.add_new_type') }}</div>
                <div class="card-body">
                    <form action="{{ route('subscription.types.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">{{ __('subscription_types.type_name') }}</label>
                            <input type="text" name="name" class="form-control" required placeholder="{{ __('subscription_types.type_name_placeholder') }}">
                        </div>
                        <button type="submit" class="btn btn-dark w-100">{{ __('subscription_types.save_type') }}</button>
                    </form>
                </div>
            </div>

            <!-- إضافة بند تفصيلي جديد -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-secondary text-white fw-bold">{{ __('subscription_types.add_new_detail') }}</div>
                <div class="card-body">
                    <form action="{{ route('subscription.details.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">{{ __('subscription_types.select_type') }}</label>
                            <select name="subscription_type_id" class="form-control" required>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">{{ __('subscription_types.detail_name') }}</label>
                            <input type="text" name="name" class="form-control" required placeholder="{{ __('subscription_types.detail_name_placeholder') }}">
                        </div>
                        <button type="submit" class="btn btn-secondary w-100">{{ __('subscription_types.add_detail') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- عرض الأنواع والبنود الحالية -->
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">{{ __('subscription_types.registered_types_details') }}</div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('subscription_types.type_name') }}</th>
                                <th>{{ __('subscription_types.associated_details') }}</th>
                                <th class="text-center">{{ __('subscription_types.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($types as $type)
                            <tr>
                                <td class="fw-bold">
                                    {{ $type->name }}
                                </td>
                                <td>
                                    <ul class="mb-0 ps-3">
                                        @forelse($type->details as $detail)
                                            <li class="d-flex justify-content-between align-items-center mb-1">
                                                <span>{{ $detail->name }}</span>
                                                <form action="{{ route('subscription.details.destroy', $detail->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm text-danger p-0" title="{{ __('subscription_types.delete_detail') }}">🗑️</button>
                                                </form>
                                            </li>
                                        @empty
                                            <span class="text-muted small">{{ __('subscription_types.no_details') }}</span>
                                        @endforelse
                                    </ul>
                                </td>
                                <td class="text-center">
                                    <form action="{{ route('subscription.types.destroy', $type->id) }}" method="POST" onsubmit="return confirm('{{ __('subscription_types.confirm_delete_type') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="{{ __('subscription_types.delete_type') }}">{{ __('subscription_types.delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">{{ __('subscription_types.no_types') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection