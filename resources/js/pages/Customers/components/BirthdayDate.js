import React, {useCallback, useState} from 'react';
import {DatePicker, Modal, Select, TextField} from "@shopify/polaris";

const BirthdayDate = ({date, onChange}) => {
  const initDate = date || '01-01-2000';
  const [active, toggleModal] = useState(false);
  const [{month, year}, setDate] = useState({month: (new Date(initDate)).getMonth(), year: (new Date(initDate)).getFullYear()});
  const [selectedDates, setSelectedDates] = useState({
    start: new Date(initDate),
    end: new Date(initDate),
  });
  const [selected, setSelected] = useState((new Date(initDate)).getFullYear().toString());

  const handleSelectChange = useCallback((year, month) => {
    setDate({month, year: year});
    setSelected('' + year);
  }, []);

  const makeYearsRange = (from, to) => {
    const result = [];
    for (let i = from; i <= to; i++) {
      result.push({
        label: `${i}`, value: `${i}`
      });
    }

    return result;
  };

  const options = makeYearsRange(1900, (new Date()).getFullYear());

  const handleMonthChange = useCallback(
    (month, year) => {
      setDate({month, year});
      handleSelectChange(year, month);
    },[]
  );

  const onSave = () => {
    onChange(selectedDates.start.toLocaleDateString(), 'birthday');
    toggleModal(!active);
  };

  const onCancel = () => {
    onChange(null, 'birthday');
    toggleModal(!active);
  };

  const datePicker = (<DatePicker
    month={month}
    year={year}
    onChange={setSelectedDates}
    onMonthChange={handleMonthChange}
    selected={selectedDates}
  />);

  const modal = (<Modal
    open={active}
    onClose={() => toggleModal(!active)}
    title="Birthday Date"
    primaryAction={{
      content: 'Save',
      onAction: onSave,
    }}
    secondaryActions={[
      {
        content: 'Cancel',
        onAction: onCancel,
      },
    ]}
  >
    <Modal.Section>
      <div>
        <Select
          label="Select Year"
          options={options}
          onChange={(value) => handleSelectChange(value, 0)}
          value={selected}
        />
        <br />
      { datePicker }
      </div>
    </Modal.Section>
  </Modal>);

  return (<React.Fragment>
    <TextField
      type="text"
      label="Birthday Date"
      value={date || ''}
      onFocus={() => toggleModal(!active)}
    />
    { modal }
  </React.Fragment>);
};

export default BirthdayDate;