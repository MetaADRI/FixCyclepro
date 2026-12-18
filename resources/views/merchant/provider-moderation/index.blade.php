@extends('merchant.layouts.main')
@section('content')
<div class="page">
    <div class="page-content">
        @include('merchant.shared.errors-and-messages')
        <div class="panel panel-bordered">
            <header class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-shield" aria-hidden="true"></i> Provider reliability moderation</h3>
            </header>
            <div class="panel-body container-fluid">
                <h4>Open reports and appeals</h4>
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Provider</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Details</th>
                            <th>Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cases as $case)
                            @if ($case['kind'] === 'report')
                                <tr>
                                    <td>#{{ $case['id'] }}</td>
                                    <td>{{ $case['provider'] }}</td>
                                    <td>{{ $case['customer'] }}@if (!empty($case['reporter_flagged'])) <span class="label label-danger">Flagged</span>@endif</td>
                                    <td>{{ str_replace('_', ' ', $case['status']) }}</td>
                                    <td>
                                        <div>Report: {{ $case['reason'] ?: '-' }}</div>
                                        <div>Provider: {{ $case['provider_response'] ?: '-' }}</div>
                                        @if (!empty($case['reported_arrival']))
                                            <div><span class="label label-info">Arrival evidence</span></div>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('merchant.provider-moderation.resolve', $case['id']) }}" class="form-inline">
                                            @csrf
                                            <select name="decision" class="form-control input-sm" required>
                                                <option value="dismiss">Dismiss</option>
                                                <option value="uphold_reason">Uphold with reason</option>
                                                <option value="uphold_no_reason">Uphold without reason</option>
                                            </select>
                                            <input type="text" name="note" class="form-control input-sm" maxlength="2000" placeholder="Note">
                                            <button type="submit" class="btn btn-sm btn-primary">Resolve</button>
                                        </form>
                                    </td>
                                </tr>
                            @else
                                <tr>
                                    <td>#{{ $case['id'] }}</td>
                                    <td>{{ $case['provider'] }}</td>
                                    <td>-</td>
                                    <td>appealed</td>
                                    <td>{{ $case['appeal_note'] ?: $case['reason'] }}</td>
                                    <td><a class="btn btn-sm btn-primary" href="#penalty-{{ $case['id'] }}">Review penalty</a></td>
                                </tr>
                            @endif
                        @endforelse
                    </tbody>
                </table>
                @if (empty($cases))
                    <p>No open reports or appeals.</p>
                @endif

                <h4 class="mt-4">Reversible penalties</h4>
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Provider</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Details</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penalties as $penalty)
                            <tr id="penalty-{{ $penalty['id'] }}">
                                <td>#{{ $penalty['id'] }}</td>
                                <td>{{ $penalty['provider'] }}</td>
                                <td>{{ str_replace('_', ' ', $penalty['type']) }}@if ($penalty['stars']) · {{ $penalty['stars'] }} stars @endif</td>
                                <td>{{ str_replace('_', ' ', $penalty['status']) }}</td>
                                <td>
                                    <div>{{ $penalty['reason'] }}</div>
                                    @if (!empty($penalty['appeal_note']))<div>Appeal: {{ $penalty['appeal_note'] }}</div>@endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('merchant.provider-moderation.reverse', $penalty['id']) }}">
                                        @csrf
                                        <input type="text" name="note" class="form-control input-sm" maxlength="2000" placeholder="Note">
                                        <button type="submit" class="btn btn-sm btn-danger">Reverse</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No reversible penalties.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
