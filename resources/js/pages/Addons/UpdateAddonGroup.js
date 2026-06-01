import React, {useState, useEffect} from 'react';
import {withRouter} from "react-router-dom";
import AddonGroupForm from "./components/AddonGroupForm";
import {showMessage} from "../../utils";

function UpdateAddonGroup({api, match}) {
  const [group, setGroup] = useState({
    name: '',
    heading: '',
    currentItem: '',
    items: [],
  });

  useEffect(() => {
    fetchGroup();
  }, []);

  const fetchGroup = () => {
    api.get(`/api/addon-groups/${match.params.id}/edit`, (err, res) => {
      if (!err) {
        setGroup({
          name: res.name,
          heading: res.heading,
          currentItem: '',
          items: res.items,
        });
      } else {
        showMessage('Error', err.error, 'error');
      }
    });
  };

  const saveGroup = () => {
    api.put(`/api/addon-groups/${match.params.id}`, {
      name: group.name,
      heading: group.heading,
      productIds: group.items.map(item => item.id),
    }, (err, res) => {
      if (!err) {
        showMessage('Success', res.message, 'success');
      } else {
        showMessage('Error', err.error, 'error');
      }
    });
  };

  return (
    <AddonGroupForm api={api} group={group} setGroup={setGroup} save={saveGroup}/>
  );
}

export default withRouter(UpdateAddonGroup);
