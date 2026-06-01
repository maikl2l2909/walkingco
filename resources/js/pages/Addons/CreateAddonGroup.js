import React, {useState} from 'react';
import {withRouter} from "react-router-dom";
import AddonGroupForm from "./components/AddonGroupForm";
import {showMessage} from "../../utils";

function CreateAddonGroup({api}) {
  const [group, setGroup] = useState({
    name: '',
    heading: '',
    currentItem: '',
    items: [],
  });

  const saveGroup = () => {
    const data = {
      name: group.name,
      heading: group.heading,
      productIds: group.items.map(item => item.id),
    };

    api.post('/api/addon-groups', data, (err, res) => {
      if (!err) {
        showMessage('Success', res.message, 'success');
      } else {
        showMessage('Error', err.error, 'error');
      }
    });
  };

  return (
    <AddonGroupForm api={api} group={group} setGroup={setGroup} save={saveGroup} />
  );
}

export default withRouter(CreateAddonGroup);
