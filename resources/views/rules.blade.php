<article><h2>Compatibility rules</h2><p>Test a complete configuration before publishing. Remove a rule from the draft to disable it. Earlier published versions are listed below.</p>
<form method="post" action="/admin/rules">@csrf
<label>Draft rules<textarea name="rules" rows="18" spellcheck="false">{{ old('rules',json_encode(App\Shop::rules(),JSON_PRETTY_PRINT)) }}</textarea></label>
<div class="fields">@foreach(array_slice(App\Shop::CATEGORIES,0,8) as $category)
<label>{{ $category }}<select name="ids[]" required>
@foreach($variants->where('category',$category)->where('published',true) as $v)<option value="{{ $v->id }}" @selected(in_array($v->id,old('ids',[])))>{{ $v->name }}</option>@endforeach
</select></label>@endforeach</div>
<button name="action" value="test">Test draft</button><button name="action" value="publish">Publish tested draft</button>
</form></article>
@php($ruleRevisions = DB::table('rule_history')->latest('id')->limit(30)->get())
<article class="card">
<div class="card-head"><div><h2>Published versions</h2><p class="hint">The newest version is live in the PC builder.</p></div><span class="count">{{ $ruleRevisions->count() }}</span></div>
<div class="scroll"><table class="records"><thead><tr><th>Version</th><th>Published (UTC)</th><th>Staff</th><th></th></tr></thead><tbody>
@forelse($ruleRevisions as $revision)
<tr><td data-heading="Version">#{{ $revision->id }} @if($loop->first)<span class="badge green">Live</span>@endif</td><td data-heading="Published (UTC)">{{ $revision->created_at }}</td><td data-heading="Staff">#{{ $revision->user_id }}</td>
<td><button type="button" class="small ghost" data-open="rules-modal" data-fill="{{ json_encode(['title' => 'Rules version #'.$revision->id, 'subtitle' => 'Published '.$revision->created_at.' UTC', 'snapshot' => json_encode(json_decode($revision->rules), JSON_PRETTY_PRINT)]) }}">@include('admin-icon', ['name' => 'eye', 'size' => 14]) View</button></td></tr>
@empty<tr><td colspan="4" class="empty">No published versions yet.</td></tr>@endforelse
</tbody></table></div></article>
<x-sheet id="rules-modal" kind="modal" title="Rules version" subtitle=" ">
<textarea name="snapshot" rows="26" readonly spellcheck="false" aria-label="Rules snapshot"></textarea>
</x-sheet>
