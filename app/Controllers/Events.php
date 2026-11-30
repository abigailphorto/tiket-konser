<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketTypeModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Events extends BaseController
{
    public function index()
    {
        $model = new EventModel();

        return view('events/index', [
            'events' => $model->getPublished(),
        ]);
    }

    public function show(string $slug)
    {
        $event = (new EventModel())->findPublishedBySlug($slug);

        if ($event === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $ticketTypes = (new TicketTypeModel())->getByEvent((int) $event['id']);

        return view('events/show', [
            'event'       => $event,
            'ticketTypes' => $ticketTypes,
        ]);
    }
}