import React, {useState} from "react";
import {
    Modal,
    Card,
    FormLayout,
    TextField,
} from '@shopify/polaris';
import {showMessage} from "../../../utils";
import BrandsAutocompleteMultiple from "./BrandsAutocompleteMultiple";

function ModalAddEvent ({currentEvent, setCurrentEvent, brands, api, active, handleChange, onChangeParams}) {
    
    if (currentEvent.realDate !== undefined) {
        currentEvent.start = currentEvent.realDate;
    }
    const getErrorMessage = (errors) => {
        let errorMessage = '';
        for (var key in errors) {
            errorMessage += errors[key] + '<br/>';
        }
        return errorMessage;
    }
    
    const handleCreate = (eventCalendar) => {
        api.post('/api/calendar-events/create-event', eventCalendar, (err, res) => {
            if (!err) {
                setCurrentEvent(eventCalendar);
                handleChange();
                onChangeParams();
            } else {
                showMessage('Error', 'Create event error. Fix the next errors: ' + getErrorMessage(err.errors), 'error', 25000);
            }
        })
    }

    const handleUpdate = (eventCalendar) => {
        api.put('/api/calendar-events/update-event', eventCalendar, (err, res) => {
            if (!err) {
                setCurrentEvent(eventCalendar);
                handleChange();
                onChangeParams();
            } else {
                showMessage('Error', 'Update event error. Fix the next errors: ' + getErrorMessage(err.errors), 'error', 25000);
            }
        })
    }

    const handleDelete = (eventCalendar) => {
        const isDelete = confirm(`Delete event: ${eventCalendar.title}`);
        if (isDelete) {
            api.delete(`/api/calendar-events/delete-event/${eventCalendar.id}`, (err, res) => {
                if (!err) {
                    setCurrentEvent(currentEvent);
                    handleChange();
                    onChangeParams();
                } else {
                    showMessage('Error', 'Delete event error. Fix the next errors: ' + getErrorMessage(err.errors), 'error', 25000);
                }
            })
        }
    }
    
    const handleChangeTitle = (value) => {
        setCurrentEvent({
            ...currentEvent,
            title: value
        });
    }

    const handleChangeStartDate = (value) => {
        setCurrentEvent({
            ...currentEvent,
            start: value,
            realDate: currentEvent.realDate !== undefined ? value : undefined
        });
    }
    
    return (
        <Modal
            open={active}
            onClose={handleChange}
            title={currentEvent.id ? "Change Event" : "Add New Event"}
            primaryAction={{
                content: currentEvent.id ? "Save changes" : "Create" ,
                onAction: currentEvent.id ? () => handleUpdate(currentEvent) : () => handleCreate(currentEvent),
            }}
            secondaryActions={[
                {
                    content: "Delete",
                    onAction: () => handleDelete(currentEvent),
                    destructive: true,
                    disabled: (!currentEvent.id ? true : false),
                },
                {
                    content: 'Close',
                    onAction: handleChange,
                }
            ]}
        >
            <Modal.Section>
                <Card sectioned>
                    <FormLayout.Group>
                        <TextField
                            type="date"
                            label="Date:"
                            value={currentEvent.start}
                            onChange={handleChangeStartDate}
                        />
                    </FormLayout.Group>
                    <FormLayout.Group>
                        <TextField
                            type="text"
                            label="Title"
                            value={currentEvent.title}
                            onChange={handleChangeTitle}
                        />
                    </FormLayout.Group>
                    <FormLayout.Group>
                        <BrandsAutocompleteMultiple
                          brands={brands}
                          currentEvent={currentEvent}
                          setCurrentEvent={setCurrentEvent}
                        />
                    </FormLayout.Group>
                </Card>
            </Modal.Section>
        </Modal>
    );
}

export default ModalAddEvent;