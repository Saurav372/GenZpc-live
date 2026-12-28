@foreach(DB::table('ticket_events')->where('request_id',$ticket->id)->orderBy('id')->get() as $event)
<p><b>{{ $event->user_id===$ticket->user_id?'Customer':'GENZPC' }}</b> · {{ $event->created_at }} UTC<br>{{ $event->message }}</p>
@endforeach
<form method="post" action="{{ $staff?'/admin':'' }}/tickets/{{ $ticket->id }}">@csrf
@if($staff)<select name="status"><option value="waiting">Waiting for customer</option><option value="resolved">Resolved</option><option value="open">Open</option></select>@endif
<input required name="message" maxlength="2500" placeholder="Reply"><button>Send reply</button></form>
