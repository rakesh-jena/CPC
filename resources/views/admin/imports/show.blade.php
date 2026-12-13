@extends('admin.layout')

@section('title', $table)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $table }}</h1>
            <p>Staging data preview. No production writes are performed from this screen.</p>
        </div>

        <a class="btn" href="{{ route('admin.imports.index') }}">Back</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    @if ($rows->count() > 0)
                        @foreach (array_keys((array) $rows->first()) as $k)
                            <th>{{ $k }}</th>
                        @endforeach
                    @endif
                </tr>
            </thead>

            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ((array) $row as $v)
                            <td class="truncate">{{ $v }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="100%">No rows.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $rows->links() }}
    </div>
@endsection
